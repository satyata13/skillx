| ID | Suite | Test | Result | ms |
|---|---|---|---|---|
| ST01 | System: authentication and registration | landing page loads (200) and shows the product name | PASS | 3.3 |
| ST02 | System: authentication and registration | protected page redirects a logged-out visitor to login | PASS | 1.1 |
| ST03 | System: authentication and registration | registration rejects short name, bad email and mismatched passwords | PASS | 3.4 |
| ST04 | System: authentication and registration | registration with valid data creates the account and opens My skills | PASS | 57.3 |
| ST05 | System: authentication and registration | registering the same email twice is refused | PASS | 4.7 |
| ST06 | System: authentication and registration | login with a wrong password fails with a clear message | PASS | 52.2 |
| ST07 | System: authentication and registration | login gives a new session id (session fixation protection) | PASS | 116.5 |
| ST08 | System: skills and profile | A adds Guitar (teach) and Excel (learn); B adds the opposite | PASS | 40.8 |
| ST09 | System: skills and profile | adding a skill as both teach and learn is refused | PASS | 7.6 |
| ST10 | System: skills and profile | a skill missing from the catalog can be created by a student | PASS | 7.9 |
| ST11 | System: skills and profile | profile saves availability days and a LinkedIn link | PASS | 25.2 |
| ST12 | System: skills and profile | a LinkedIn field pointing to another site is rejected | PASS | 8.6 |
| ST13 | System: skills and profile | a real PNG photo uploads and appears on the profile | PASS | 13.4 |
| ST14 | System: skills and profile | a PHP script disguised as .png is rejected | PASS | 8.8 |
| ST15 | System: skills and profile | a photo over 2 MB is rejected | PASS | 1106 |
| ST16 | System: matching, requests and notifications | B shows up in A's matches as a two-way match, free on Sat | PASS | 3.2 |
| ST17 | System: matching, requests and notifications | A sends B a swap request (Guitar for Excel) | PASS | 14.3 |
| ST18 | System: matching, requests and notifications | the same open request cannot be sent twice | PASS | 6.2 |
| ST19 | System: matching, requests and notifications | B is notified about the request | PASS | 2.5 |
| ST20 | System: matching, requests and notifications | A cannot accept their own request (authorisation check) | PASS | 11.9 |
| ST21 | System: matching, requests and notifications | B accepts and is taken to booking; A is notified | PASS | 16.7 |
| ST22 | System: sessions, check-in codes and planner | A books a session; A sees the 4-digit check-in code | PASS | 17.4 |
| ST23 | System: sessions, check-in codes and planner | booking an overlapping slot is refused (clash detection) | PASS | 8.8 |
| ST24 | System: sessions, check-in codes and planner | booking a time in the past is refused | PASS | 7.4 |
| ST25 | System: sessions, check-in codes and planner | online session with a non-URL location is refused | PASS | 7.6 |
| ST26 | System: sessions, check-in codes and planner | the booker cannot check in to their own session | PASS | 8.5 |
| ST26b | System: sessions, check-in codes and planner | check-in to a session that does not exist gets its own message | PASS | 8.1 |
| ST27 | System: sessions, check-in codes and planner | check-in is refused more than 30 minutes before the start | PASS | 8.7 |
| ST28 | System: sessions, check-in codes and planner | session planner builds a 4-session plan for the accepted swap | PASS | 4.6 |
| ST29 | System: sessions, check-in codes and planner | another student cannot open the planner for someone else's swap | PASS | 58.8 |
| ST30 | System: completion, reviews, endorsements, board, chat, API | A marks the swap complete | PASS | 10.8 |
| ST31 | System: completion, reviews, endorsements, board, chat, API | B reviews A with 5 stars and endorses Guitar; A's profile shows it verified | PASS | 18.4 |
| ST32 | System: completion, reviews, endorsements, board, chat, API | a second review of the same swap is refused | PASS | 6.5 |
| ST33 | System: completion, reviews, endorsements, board, chat, API | Help board post notifies students who teach that skill | PASS | 11.6 |
| ST34 | System: completion, reviews, endorsements, board, chat, API | chat: A sends a message and B receives it through polling | PASS | 8.6 |
| ST35 | System: completion, reviews, endorsements, board, chat, API | bookmark API toggles a saved student on and off | PASS | 12 |
| ST36 | System: completion, reviews, endorsements, board, chat, API | live search API finds a skill as you type | PASS | 1.5 |
| ST37 | System: completion, reviews, endorsements, board, chat, API | assistant API answers "who can teach me excel" with Test Bravo | PASS | 7.4 |
| ST38 | System: security (OWASP-style probes) | POST without a CSRF token is rejected with 403 | PASS | 1.2 |
| ST39 | System: security (OWASP-style probes) | SQL injection in login ("' OR '1'='1") does not log in | PASS | 3 |
| ST40 | System: security (OWASP-style probes) | SQL injection in the browse search returns a normal page, no SQL error | PASS | 3 |
| ST41 | System: security (OWASP-style probes) | reflected XSS: script in the search box is escaped | PASS | 2.8 |
| ST42 | System: security (OWASP-style probes) | stored XSS: script in a bio is escaped on the profile | PASS | 14.3 |
| ST43 | System: security (OWASP-style probes) | a student is redirected away from admin pages | PASS | 1.2 |
| ST44 | System: security (OWASP-style probes) | JSON APIs return 401 when logged out | PASS | 1 |
| ST45 | System: security (OWASP-style probes) | assistant refuses messages over 500 characters | PASS | 5.4 |
| ST46 | System: security (OWASP-style probes) | passwords are never shown in page source | PASS | 6.8 |
| ST56 | System: credits (learn without a swap) | a new student starts with 30 welcome credits, shown in the ledger | PASS | 2.8 |
| ST57 | System: credits (learn without a swap) | A asks B for an Excel lesson paid in credits, with no skill offered back | PASS | 29.1 |
| ST58 | System: credits (learn without a swap) | a lesson costing more than the learner has cannot be booked (240 min = 40 > 30) | PASS | 12.5 |
| ST59 | System: credits (learn without a swap) | booking a 60-minute lesson holds 10 credits from the learner | FAIL | 23.1 |
| ST60 | System: credits (learn without a swap) | the tutor cannot mark a paid lesson done without the learner | PASS | 9.4 |
| ST61 | System: credits (learn without a swap) | tutor checks in with the learner's code and is paid 10 credits | FAIL | 8.2 |
| ST62 | System: credits (learn without a swap) | cancelling a booked lesson gives the credits back | PASS | 33.8 |
| ST63 | System: credits (learn without a swap) | with less than 10 credits a student cannot ask for a credit lesson | PASS | 77.4 |
| ST64 | System: credits (learn without a swap) | admin can give credits but cannot take more than a student has | PASS | 19.5 |
| ST65 | System: credits (learn without a swap) | welcome and admin credits cannot be redeemed for rewards | PASS | 8.7 |
| ST66 | System: credits (learn without a swap) | admin credits page shows the economy and recent activity | FAIL | 2.7 |
| ST47 | System: admin and moderation | A reports B; the report appears in the admin queue | ERROR | 13.2 |
| ST48 | System: admin and moderation | admin blocks B from the report; B is signed out on the next request | PASS | 12.1 |
| ST49 | System: admin and moderation | admin overview shows assistant analytics | PASS | 2.7 |
| ST50 | System: admin and moderation | leaderboard ranks Ananya (270 pts) and lists most-wanted skills | PASS | 4 |
| ST51 | System: admin and moderation | notifications page lists alerts and marks them all as read | PASS | 7.4 |
| ST52 | System: admin and moderation | saved page shows a bookmarked student | PASS | 17.2 |
| ST53 | System: admin and moderation | admin adds, renames and deletes a catalog skill; duplicates are refused | PASS | 40.5 |
| ST54 | System: admin and moderation | admin exchange list filters by status and offers CSV export | PASS | 1.8 |
| ST55 | System: admin and moderation | admin deletes both test students (cleanup) and they disappear | PASS | 19.7 |
