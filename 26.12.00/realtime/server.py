"""MyChatX optional WebSocket invalidation gateway (not a message transport).
Use HTTPS/WSS reverse proxy; requires PHP-issued short-lived HMAC ticket.
"""
import asyncio
import base64
import hashlib
import hmac
import os
import time
from urllib.parse import urlparse
import pymysql
from fastapi import FastAPI, WebSocket, WebSocketDisconnect

app = FastAPI(docs_url=None, redoc_url=None, openapi_url=None)
SECRET = os.environ.get("MYCHATX_WS_SECRET", "")
ALLOWED_ORIGINS = {x.strip().rstrip("/") for x in os.environ.get("MYCHATX_WS_ORIGINS", "").split(",") if x.strip()}

def authenticate(ticket: str) -> int | None:
    if len(SECRET) < 32 or len(ticket) > 512:
        return None
    try:
        decoded = base64.urlsafe_b64decode(ticket + "=" * (-len(ticket) % 4)).decode("ascii")
        uid, expiry, nonce, sig = decoded.split(":")
        if not uid.isdigit() or not expiry.isdigit() or len(nonce) != 32 or len(sig) != 64:
            return None
        if int(expiry) < time.time() or int(expiry) > time.time() + 65:
            return None
        signed = ":".join((uid, expiry, nonce))
        if not hmac.compare_digest(hmac.new(SECRET.encode(), signed.encode(), hashlib.sha256).hexdigest(), sig):
            return None
        return int(uid)
    except (ValueError, UnicodeError):
        return None

def snapshot(uid: int):
    conn = pymysql.connect(host=os.environ.get("MYCHATX_DB_HOST", "127.0.0.1"),port=int(os.environ.get("MYCHATX_DB_PORT", "3306")),user=os.environ["MYCHATX_DB_USER"],password=os.environ["MYCHATX_DB_PASSWORD"],database=os.environ.get("MYCHATX_DB_NAME", "mychatx"),connect_timeout=3,read_timeout=3)
    try:
        with conn.cursor() as cursor:
            cursor.execute("SELECT 1 FROM users WHERE id=%s AND status='active'", (uid,))
            if cursor.fetchone() is None:
                return None
            cursor.execute("""SELECT cm.conversation_id,COALESCE(MAX(m.id),0) AS last_id,COALESCE(MAX(UNIX_TIMESTAMP(m.edited_at)),0) AS edited_at,COALESCE(MAX(UNIX_TIMESTAMP(m.deleted_for_everyone_at)),0) AS deleted_at
                FROM conversation_members cm LEFT JOIN messages m ON m.conversation_id=cm.conversation_id
                WHERE cm.user_id=%s GROUP BY cm.conversation_id ORDER BY cm.conversation_id DESC LIMIT 100""", (uid,))
            return {int(cid): (int(mid), int(edited), int(deleted)) for cid, mid, edited, deleted in cursor.fetchall()}
    finally:
        conn.close()

@app.websocket("/ws")
async def websocket_events(ws: WebSocket):
    origin = ws.headers.get("origin", "").rstrip("/")
    # Browser clients must provide a precisely allowlisted origin.
    if not ALLOWED_ORIGINS or origin not in ALLOWED_ORIGINS:
        await ws.close(code=1008)
        return
    ticket = ws.query_params.get("ticket", "")
    uid = authenticate(ticket)
    if uid is None:
        await ws.close(code=1008)
        return
    try:
        last = await asyncio.to_thread(snapshot, uid)
        if last is None:
            await ws.close(code=1008)
            return
        await ws.accept()
        await ws.send_json({"type":"connected"})
        while True:
            await asyncio.sleep(2)
            current = await asyncio.to_thread(snapshot, uid)
            if current is None:
                await ws.close(code=1008)
                return
            changed = [cid for cid, state in current.items() if last.get(cid) != state]
            removed = [cid for cid in last if cid not in current]
            if changed or removed:
                await ws.send_json({"type":"conversations_changed","conversation_ids":changed+removed})
            last = current
    except (WebSocketDisconnect, RuntimeError, OSError, pymysql.MySQLError):
        try:
            await ws.close()
        except RuntimeError:
            pass
