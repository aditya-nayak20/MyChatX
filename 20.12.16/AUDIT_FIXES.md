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

## Profile and Contacts follow-up fixes
- Profile sidebar no longer prevents navigation to already-existing Calls, Groups, Channels and Settings pages.
- Profile mobile navigation retains all links with horizontal scrolling, and action targets are enlarged.
- Profile avatar preview clears correctly when no saved avatar exists; saved profile state uses type-checked fields.
- Contacts mobile navigation and filters scroll on narrow screens, with improved touch targets.
- Contacts form now invokes native HTML validation, including email validity, before saving browser-local data.

## Calls and Groups follow-up fixes
- Calls navigation no longer blocks Groups and Settings pages that already exist.
- New Call and Start a Call navigate to Contacts instead of silently choosing the first sample person.
- Calls mobile navigation shows all links, and call rows wrap rather than overflow on narrow devices.
- Groups navigation no longer blocks existing Channels and Settings pages.
- Group Add Member control is disabled for non-admin sample groups and validates form fields.
- Groups mobile navigation and tabs remain reachable on small screens.

## Channels and Communities follow-up fixes
- Channels mobile sidebar navigation remains reachable, with larger touch targets and narrow-screen layout adjustments.
- Channel update likes expose toggle state to assistive technology.
- Channel creation and publishing use native HTML form validity checks.
- Communities mobile sidebar and tabs remain reachable with scrollable navigation.
- Community creation, member/group entry and announcement submission validate form fields before updating local demo state.

## Status and Notifications follow-up fixes
- Status page now clearly labels photo/video stories as unavailable instead of implying they can be published.
- Status viewer pause button exposes its toggle state to assistive technology, and the create form validates before submission.
- Status mobile navigation and viewer controls use scrollable layout and larger touch targets.
- Notification selection buttons expose selected state, and bulk action buttons disable when there is nothing to do.
- Notification mobile navigation, filters and headers adapt to narrow screens.

## Signin and Signup follow-up fixes
- Signin no longer routes Forgot Password to an unrelated demo OTP page; recovery is explicitly marked unavailable.
- Signin prototype copy accurately distinguishes unavailable login from pending-account registration, and clears stale validation feedback.
- Signup validates trimmed names, preserves client-side password checks, and submits trimmed name/email to the existing PHP registration API.
- Both auth pages improve keyboard focus, narrow-screen spacing, and small-screen layout.
- Sign-in backend and email verification remain unimplemented; no real browser validation was performed.

## Passkey Login and Linked Devices follow-up fixes
- Passkey actions are explicitly labeled as previews; no WebAuthn credential request or real sign-in is performed.
- Passkey identifier is required, associated with status feedback, and its keyboard Enter behavior is handled explicitly.
- Passkey page gets narrower-screen layout and touch-target improvements.
- Linked Devices navigation is labeled; demo logout controls get device-specific accessible names.
- Linked Devices Expire, Logout All, and Add Demo controls disable when their actions are not applicable.
- Linked Devices layout handles narrow screens, wrapping device rows and larger touch targets.
- Real passkey authentication and device pairing/session revocation remain backend work; browser testing is still pending.

## Security Sessions and Blocked Users follow-up fixes
- Security Sessions metric now explicitly counts enabled demo toggles rather than claiming to be a real security score.
- Add Session, Revoke All and Reset Preferences controls disable when no action is available; individual revoke buttons have descriptive accessible labels.
- Blocked Users page explicitly identifies browser-only fictional contacts, and selected contact buttons expose aria-pressed state.
- Block Selected Contact now remains disabled until an available contact is chosen, including after dropdown changes.
- Both pages receive mobile navigation, responsive header/metric layouts and larger touch targets.
- No actual server-side security enforcement, blocking or session revocation was implemented; browser testing remains pending.

## Archived Chats and Starred Messages follow-up fixes
- Archived Chats explicitly describes its fictional browser-only data; selected chat and pin controls expose aria-pressed state.
- Archived Chats Add Demo disables at the 100-chat limit, with larger touch targets and scrollable mobile navigation/filters.
- Starred Messages explicitly identifies its local demo; selected messages expose aria-pressed state and search tolerates a missing chat name in stored records.
- Starred Messages Add Demo and Clear All buttons disable when no applicable action remains.
- Both pages improve narrow-screen metrics, wrapping headers, and keyboard-friendly controls.
- Real archive and star synchronization with Chats remains unimplemented; browser testing is pending.

## Group Details and Channel Details follow-up fixes
- Group Details now validates names of at least two characters before saving, labels member search for assistive technology and marks the selected group with aria-pressed.
- Group Details disables create/add-member controls at the existing demo limits, and adds mobile navigation, keyboard focus and touch-target improvements.
- Channel Details validates names before saving and exposes selected channel and follow toggle state with aria-pressed.
- Channel Details disables create, new-update and add-person controls at their respective demo limits, with narrow-screen navigation and touch-target improvements.
- Both pages clarify their browser-only demo behavior; real shared group/channel backend integration and browser testing remain pending.

## Call Screen and Call History Details follow-up fixes
- Call Screen fixes a real logic bug: accepting an incoming demo call now starts the simulated active call and timer, instead of being rejected by begin().
- Call Screen invalidates pending camera-permission requests when a call ends or camera stops, preventing a stale local preview from appearing afterward.
- Call Screen call-status updates are announced to assistive technology; mobile call controls and navigation have larger touch targets.
- Call History Details marks the selected record with aria-pressed, tolerates missing phone strings in stored sample records, and disables Add/Clear buttons when not applicable.
- Call History Details clarifies fictional data and improves mobile filters, stats and navigation.
- Real calls, signaling, WebRTC and cross-page call history sync remain unimplemented. Browser testing is pending.

## New Chat and Media follow-up fixes
- New Chat explicitly identifies fictional contacts; contact selection and favorite toggles now expose aria-pressed state.
- New Chat opens the existing Chats demo page directly, avoiding an unnecessary delayed navigation; mobile navigation, filters and touch targets are improved.
- Media explicitly describes fictional records and temporary local previews; item selection exposes aria-pressed state.
- Media form checks native validity and requires a sender name of at least two characters; temporary uploads are limited to 30 items and existing 15 MB file-size cap.
- Media checks that photo/video file extensions agree with their declared media type and disables Clear Demo when no temporary uploads remain; this is UI validation, not security-grade file verification.
- Media mobile navigation, toolbars and action buttons are improved. Real chat/media backend sync and browser testing remain pending.

## Explore and AI Assistant follow-up fixes
- Explore message date filtering now uses the current date instead of a hard-coded December 14, 2026 timestamp; selected search results expose aria-pressed state.
- Explore labels fictional data more clearly and improves mobile navigation, filter controls and touch targets.
- AI Assistant prevents creating more than 50 local demo conversations and disables New Chat at that limit.
- AI Assistant now checks room for both user and static assistant reply before adding a pair, preventing the 100-message cap from being exceeded; Clear Chat disables when empty.
- AI Assistant conversation selection exposes aria-pressed state, and its static demo reply/no-model limitation is explicit; mobile navigation and touch targets are improved.
- Search is not a real global index, and AI has no connected model or tools. Browser testing remains pending.

## AI Agents and Agent Tasks follow-up fixes
- AI Agents selected agent buttons expose aria-pressed, task titles require at least two non-whitespace characters, and existing task limits disable Create Demo Task.
- AI Agents Clear Done disables when no completed tasks remain; unknown stored agent names display a safe fallback, and mobile navigation/touch targets improve.
- Agent Tasks selected task and status filter buttons expose aria-pressed state; task creation validates minimum title length and uses native form validity.
- Agent Tasks disables Create Task at its 100-task demo limit, labels its dialog close button, and improves keyboard focus and mobile navigation.
- Both pages clarify that tasks are local simulations only. Real agent execution, orchestration, backend persistence and browser testing remain pending.

## Help & Support and About follow-up fixes
- Help & Support clearly labels local demo requests, enforces minimum lengths for name/subject/details, disables submission at the existing 30-request limit and disables Clear All when empty.
- Help & Support improves mobile navigation, FAQ layout and touch targets. No support tickets are sent to a server.
- About clarifies the prototype status, labels 20.12.15 as the frontend audit snapshot (not a released product version), and improves mobile navigation and content layout.
- All 31 frontend pages have now received a first code audit/fix pass; this is not a browser-tested, accessibility-certified or production-ready release. Integration testing, security review, backend features and real-device testing remain outstanding.

## Remaining work
- Most pages still need full visual/browser audits and should not be considered bug-free.
- Cross-page shared layout/design tokens and global navigation need further consolidation.
- Browser-based responsive, keyboard, and accessibility testing has not been run.
- OTP remains a frontend demo: no email verification service has been connected.
- Chats and calling are demos, not live messaging or WebRTC.

## Local preview
Open `20.12.15/frontend/pages/chats/index.html` through your local XAMPP host. Check 375px, 768px and desktop widths, plus sidebar links and OTP input.
