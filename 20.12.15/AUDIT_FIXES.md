# MyChatX 20.12.15 — Frontend Audit Fixes

This version is a copy of 20.12.14 with targeted frontend fixes. 20.12.14 remains unchanged.

## Fixed in this version
- Chats sidebar items now use real links to existing pages instead of nonfunctional placeholder buttons.
- New Chat and AI Assistant actions navigate to their existing pages.
- Chats details Media, Starred Messages, and Notifications entries are actionable links.
- Chats mobile bottom navigation no longer hides Communities, Channels, and Settings; it can scroll horizontally on narrow screens.
- OTP input/paste digit sanitization uses the correct non-digit regular expression; paste focus stays on the last populated digit.

## Settings page follow-up fixes
- Security & Sessions and Blocked Users are now linked from Settings security panel.
- Linked Devices action opens the existing linked-devices demo instead of an inert toast.
- Mobile Settings navigation supports horizontal scrolling and 44px minimum targets.
- Settings category buttons now expose their active state with aria-pressed.

## Remaining work
- Most pages still need full visual/browser audits and should not be considered bug-free.
- Cross-page shared layout/design tokens and global navigation need further consolidation.
- Browser-based responsive, keyboard, and accessibility testing has not been run.
- OTP remains a frontend demo: no email verification service has been connected.
- Chats and calling are demos, not live messaging or WebRTC.

## Local preview
Open `20.12.15/frontend/pages/chats/index.html` through your local XAMPP host. Check 375px, 768px and desktop widths, plus sidebar links and OTP input.
