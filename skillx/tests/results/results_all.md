| ID | Suite | Test | Result | ms |
|---|---|---|---|---|
| UT01 | Unit: helpers (includes/functions.php) | e() escapes HTML special characters | PASS | 0 |
| UT02 | Unit: helpers (includes/functions.php) | first_name() returns the first word | PASS | 0 |
| UT03 | Unit: helpers (includes/functions.php) | level_info(0): Newcomer, needs 100 for Learner | PASS | 0 |
| UT04 | Unit: helpers (includes/functions.php) | level_info(99): boundary just below Learner | PASS | 0 |
| UT05 | Unit: helpers (includes/functions.php) | level_info(100): boundary exactly at Learner | PASS | 0 |
| UT06 | Unit: helpers (includes/functions.php) | level_info(249) and (250): Learner/Mentor boundary | PASS | 0 |
| UT07 | Unit: helpers (includes/functions.php) | level_info(900): Legend has no next level and 100% progress | PASS | 0 |
| UT08 | Unit: helpers (includes/functions.php) | level_info(5000): far above top level stays Legend | PASS | 0 |
| UT09 | Unit: helpers (includes/functions.php) | level_info(175): progress is halfway between 100 and 250 | PASS | 0 |
| UT09b | Unit: helpers (includes/functions.php) | level_info(-20): negative input is treated as 0 points | PASS | 0 |
| UT10 | Unit: helpers (includes/functions.php) | days_of() keeps valid days in week order and drops junk | PASS | 0 |
| UT11 | Unit: helpers (includes/functions.php) | days_of(null) returns an empty list | PASS | 0 |
| UT12 | Unit: helpers (includes/functions.php) | day_chips() marks shared days with "on both" | PASS | 0 |
| UT13 | Unit: helpers (includes/functions.php) | time_ago(): just now / minutes / hours | PASS | 0.1 |
| UT14 | Unit: helpers (includes/functions.php) | time_ago(): yesterday / days / full date | PASS | 0 |
| UT15 | Unit: helpers (includes/functions.php) | paginate(): 25 items, 9 per page, page 2 -> offset 9, 3 page links | PASS | 0 |
| UT16 | Unit: helpers (includes/functions.php) | paginate(): single page renders no pager | PASS | 0 |
| UT17 | Unit: helpers (includes/functions.php) | paginate(): out-of-range page is clamped to the last page | PASS | 0 |
| UT18 | Unit: helpers (includes/functions.php) | paginate(): page 0 or negative is clamped to page 1 | PASS | 0 |
| UT19 | Unit: helpers (includes/functions.php) | gcal_link() converts IST to UTC and adds the duration | PASS | 0 |
| UT20 | Unit: helpers (includes/functions.php) | new_checkin_code() always returns exactly 4 digits | PASS | 0.4 |
| UT21 | Unit: helpers (includes/functions.php) | status_badge() escapes its input | PASS | 0 |
| UT22 | Unit: helpers (includes/functions.php) | avatar() builds initials from first and last name | PASS | 0 |
| UT23 | Unit: helpers (includes/functions.php) | avatar() ignores a photo file that does not exist | PASS | 0 |
| UT24 | Unit: helpers (includes/functions.php) | ticket() escapes skill names | PASS | 0.1 |
| UT25 | Unit: helpers (includes/functions.php) | stars(3.6) renders 4 filled and 1 empty star | PASS | 0 |
| UT26 | Unit: helpers (includes/functions.php) | icon() falls back to a default icon for unknown names | PASS | 0 |
| UT27 | Unit: AI assistant language understanding (includes/ai.php) | normalise_text() lowercases, trims and strips punctuation | PASS | 0.1 |
| UT28 | Unit: AI assistant language understanding (includes/ai.php) | find_skills_in_text(): exact skill name | PASS | 0.6 |
| UT29 | Unit: AI assistant language understanding (includes/ai.php) | find_skills_in_text(): alias "dsa" | PASS | 0.1 |
| UT30 | Unit: AI assistant language understanding (includes/ai.php) | find_skills_in_text(): alias "py" | PASS | 0.1 |
| UT31 | Unit: AI assistant language understanding (includes/ai.php) | find_skills_in_text(): "javascript" maps to Web Development, not Java | PASS | 0.1 |
| UT32 | Unit: AI assistant language understanding (includes/ai.php) | find_skills_in_text(): one-letter typo "guitr" -> Guitar | PASS | 0.1 |
| UT33 | Unit: AI assistant language understanding (includes/ai.php) | find_skills_in_text(): "France" is not mistaken for French | PASS | 0.1 |
| UT34 | Unit: AI assistant language understanding (includes/ai.php) | find_skills_in_text(): symbols in names, "C++" | PASS | 0.1 |
| UT35 | Unit: AI assistant language understanding (includes/ai.php) | find_skills_in_text(): no skill in text returns empty | PASS | 0.1 |
| UT36 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("hello") = greeting | PASS | 0 |
| UT37 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("") = empty | PASS | 0 |
| UT38 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("thanks!") = thanks | PASS | 0.1 |
| UT39 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("who can teach me guitar") = find_teacher | PASS | 0.2 |
| UT40 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("I want to learn SQL") = find_teacher | PASS | 0 |
| UT41 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("suggest a swap") = matches | PASS | 0.2 |
| UT42 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("when is my next session") = next_session | PASS | 0 |
| UT43 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("any pending requests?") = pending | PASS | 0 |
| UT44 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("what should I learn next") = trending | PASS | 0 |
| UT45 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("what should i teach") = teach_advice | PASS | 0 |
| UT46 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("my points") = my_stats | PASS | 0.1 |
| UT47 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("how do points work") = faq_points | PASS | 0.2 |
| UT48 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("how to book a session") = faq_book | PASS | 0.1 |
| UT49 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("how does the check-in code work") = faq_checkin | PASS | 0.1 |
| UT50 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("how do I report a user") = faq_report | PASS | 0.2 |
| UT51 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("switch to dark mode") = faq_theme | PASS | 0.3 |
| UT52 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("what can you do") = help | PASS | 0.2 |
| UT53 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("asdfgh qwerty") = unknown | PASS | 0.1 |
| UT54 | Unit: AI session planner (includes/ai.php) | generate_plan(Java, Beginner) returns 4 sessions starting at the basics | PASS | 0 |
| UT55 | Unit: AI session planner (includes/ai.php) | generate_plan(Java, Intermediate) skips the first quarter | PASS | 0 |
| UT56 | Unit: AI session planner (includes/ai.php) | generate_plan(Java, Advanced) starts at the second half | PASS | 0 |
| UT57 | Unit: AI session planner (includes/ai.php) | generate_plan() clamps session count to 2..8 | PASS | 0 |
| UT58 | Unit: AI session planner (includes/ai.php) | generate_plan() works for a skill with no built-in syllabus | PASS | 0 |
| UT59 | Unit: AI session planner (includes/ai.php) | every planned session has all required fields | PASS | 0 |
| UT60 | Unit: AI session planner (includes/ai.php) | the last session is always a mini project | PASS | 0 |
| UT61 | Unit: AI session planner (includes/ai.php) | with no API key the AI planner returns null (falls back safely) | PASS | 0 |
| UT62 | Unit: AI session planner (includes/ai.php) | ai_online() is false when no key is configured | PASS | 0 |
| UT63 | Unit: credits (includes/credits.php) | lesson_cost(): 60 min = 10, 90 min = 15, 30 min = 5 | PASS | 0 |
| UT64 | Unit: credits (includes/credits.php) | lesson_cost(): part credits round up (45 min = 8), 0 or negative = 0 | PASS | 0 |
| UT65 | Unit: credits (includes/credits.php) | redeemable_credits(): only earned credits, never above the balance | PASS | 0 |
| UT66 | Unit: credits (includes/credits.php) | every reward has a name, a positive cost and a description | PASS | 0 |
| UT67 | Unit: credits (includes/credits.php) | the minimum balance to ask for a lesson is the cost of one hour | PASS | 0 |
| UT68 | Unit: credits (includes/credits.php) | assistant intents: "how do credits work" = faq_credits, "my credits" = my_stats | PASS | 0.1 |
| IT01 | Integration: matching, points, reliability (PHP + MySQL) | find_matches(Garv) ranks two-way matches first (Priya, Rohan) | PASS | 0.5 |
| IT02 | Integration: matching, points, reliability (PHP + MySQL) | find_matches() reports shared free days (Garv and Priya: Wed, Sat) | PASS | 0.8 |
| IT03 | Integration: matching, points, reliability (PHP + MySQL) | find_matches() never returns blocked students | PASS | 2.3 |
| IT04 | Integration: matching, points, reliability (PHP + MySQL) | find_matches() for a student with no skills is empty | PASS | 1.2 |
| IT05 | Integration: matching, points, reliability (PHP + MySQL) | user_points(Ananya) = 2 swaps x50 + 4 sessions x20 + 9 stars x10 = 270 | PASS | 0.3 |
| IT06 | Integration: matching, points, reliability (PHP + MySQL) | user_points(Garv) = 0 with no completed activity | PASS | 0.4 |
| IT07 | Integration: matching, points, reliability (PHP + MySQL) | user_rating(Ananya) = 4.5 from 2 reviews | PASS | 0.1 |
| IT08 | Integration: matching, points, reliability (PHP + MySQL) | reliability(Arnav) = 2 done / (2 done + 1 missed) = 67% | PASS | 0.1 |
| IT09 | Integration: matching, points, reliability (PHP + MySQL) | reliability() is null for a student with no past sessions | PASS | 0.1 |
| IT10 | Integration: matching, points, reliability (PHP + MySQL) | profile_completeness(Garv) = 83% and the first missing item is the photo | PASS | 0.1 |
| IT11 | Integration: matching, points, reliability (PHP + MySQL) | endorsement_counts(Ananya) = 1 endorsement for Web Development | PASS | 0.1 |
| IT12 | Integration: matching, points, reliability (PHP + MySQL) | notify() adds an unread notification | PASS | 1.4 |
| IT13 | Integration: matching, points, reliability (PHP + MySQL) | pending_requests_count(Garv) = 2 (Priya swap, Kabir credit lesson) | PASS | 0.2 |
| IT14 | Integration: matching, points, reliability (PHP + MySQL) | foreign keys cascade: deleting a student removes their skills and requests | PASS | 1.6 |
| IT15 | Integration: matching, points, reliability (PHP + MySQL) | unique constraint stops the same review being saved twice | PASS | 0.1 |
| IT16 | Integration: AI assistant answers from live data | assistant: "who can teach me python" names Arnav and links a swap request | PASS | 0.7 |
| IT17 | Integration: AI assistant answers from live data | assistant: answers include shared free days | PASS | 0.5 |
| IT18 | Integration: AI assistant answers from live data | assistant: skill nobody teaches points to the Help board | PASS | 0.4 |
| IT19 | Integration: AI assistant answers from live data | assistant: "teach me origami" (unknown skill) asks which skill | PASS | 0.2 |
| IT20 | Integration: AI assistant answers from live data | assistant: next session lists Rohan | PASS | 0.5 |
| IT21 | Integration: AI assistant answers from live data | assistant: pending requests lists Priya | PASS | 0.4 |
| IT22 | Integration: AI assistant answers from live data | assistant: suggest a swap returns two-way partners | PASS | 0.7 |
| IT23 | Integration: AI assistant answers from live data | assistant: trending lists French as most wanted | PASS | 0.5 |
| IT24 | Integration: AI assistant answers from live data | assistant: my points reports Newcomer for Garv | PASS | 1 |
| IT25 | Integration: AI assistant answers from live data | assistant: unknown question with no API key falls back politely | PASS | 0.3 |
| IT26 | Integration: AI assistant answers from live data | assistant: SQL injection text is treated as plain text | PASS | 0.6 |
| IT27 | Integration: credits (hold, pay, refund, redeem) | seed data: Rohan has 40 (earned 10), Ishaan 5 with 15 held | PASS | 0.6 |
| IT28 | Integration: credits (hold, pay, refund, redeem) | ledger integrity: every student's balance equals the sum of their transactions | PASS | 0.2 |
| IT29 | Integration: credits (hold, pay, refund, redeem) | booking a lesson the learner cannot afford holds nothing (minimum before a session) | PASS | 2.1 |
| IT30 | Integration: credits (hold, pay, refund, redeem) | with enough credits the cost is held at booking | PASS | 2.1 |
| IT31 | Integration: credits (hold, pay, refund, redeem) | holding the same lesson twice is refused | PASS | 0.3 |
| IT32 | Integration: credits (hold, pay, refund, redeem) | check-in pays the tutor exactly once | PASS | 1.4 |
| IT33 | Integration: credits (hold, pay, refund, redeem) | a paid lesson cannot then be refunded | PASS | 0.3 |
| IT34 | Integration: credits (hold, pay, refund, redeem) | cancelling a held lesson refunds the learner exactly once | PASS | 2 |
| IT35 | Integration: credits (hold, pay, refund, redeem) | credit_move() never lets a balance go below zero | PASS | 0.5 |
| IT36 | Integration: credits (hold, pay, refund, redeem) | swap sessions are never charged or paid | PASS | 0.5 |
| IT37 | Integration: credits (hold, pay, refund, redeem) | only earned credits can be redeemed: Ishaan (no teaching) is refused | PASS | 0.5 |
| IT38 | Integration: credits (hold, pay, refund, redeem) | Rohan redeems a certificate (40): credits taken, request pending | PASS | 2 |
| IT39 | Integration: credits (hold, pay, refund, redeem) | admin rejects the reward: credits come back, and it cannot be decided twice | PASS | 1.5 |
| IT40 | Integration: credits (hold, pay, refund, redeem) | an unknown reward is refused | PASS | 0 |
| IT41 | Integration: credits (hold, pay, refund, redeem) | ledger integrity still holds after every test above | PASS | 0.1 |
| IT42 | Integration: credits (hold, pay, refund, redeem) | assistant: "my credits" reports the balance and links to Credits | PASS | 1.1 |
| ST01 | System: authentication and registration | landing page loads (200) and shows the product name | PASS | 3.1 |
| ST02 | System: authentication and registration | protected page redirects a logged-out visitor to login | PASS | 2.5 |
| ST03 | System: authentication and registration | registration rejects short name, bad email and mismatched passwords | PASS | 3.6 |
| ST04 | System: authentication and registration | registration with valid data creates the account and opens My skills | PASS | 57.1 |
| ST05 | System: authentication and registration | registering the same email twice is refused | PASS | 3.6 |
| ST06 | System: authentication and registration | login with a wrong password fails with a clear message | PASS | 52.5 |
| ST07 | System: authentication and registration | login gives a new session id (session fixation protection) | PASS | 118.9 |
| ST08 | System: skills and profile | A adds Guitar (teach) and Excel (learn); B adds the opposite | PASS | 41 |
| ST09 | System: skills and profile | adding a skill as both teach and learn is refused | PASS | 6.9 |
| ST10 | System: skills and profile | a skill missing from the catalog can be created by a student | PASS | 10.8 |
| ST11 | System: skills and profile | profile saves availability days and a LinkedIn link | PASS | 24.3 |
| ST12 | System: skills and profile | a LinkedIn field pointing to another site is rejected | PASS | 6.8 |
| ST13 | System: skills and profile | a real PNG photo uploads and appears on the profile | PASS | 14.1 |
| ST14 | System: skills and profile | a PHP script disguised as .png is rejected | PASS | 8.4 |
| ST15 | System: skills and profile | a photo over 2 MB is rejected | PASS | 1107.8 |
| ST16 | System: matching, requests and notifications | B shows up in A's matches as a two-way match, free on Sat | PASS | 5.6 |
| ST17 | System: matching, requests and notifications | A sends B a swap request (Guitar for Excel) | PASS | 17.5 |
| ST18 | System: matching, requests and notifications | the same open request cannot be sent twice | PASS | 8.3 |
| ST19 | System: matching, requests and notifications | B is notified about the request | PASS | 3.5 |
| ST20 | System: matching, requests and notifications | A cannot accept their own request (authorisation check) | PASS | 13.2 |
| ST21 | System: matching, requests and notifications | B accepts and is taken to booking; A is notified | PASS | 13.9 |
| ST22 | System: sessions, check-in codes and planner | A books a session; A sees the 4-digit check-in code | PASS | 22 |
| ST23 | System: sessions, check-in codes and planner | booking an overlapping slot is refused (clash detection) | PASS | 10.8 |
| ST24 | System: sessions, check-in codes and planner | booking a time in the past is refused | PASS | 9.8 |
| ST25 | System: sessions, check-in codes and planner | online session with a non-URL location is refused | PASS | 8 |
| ST26 | System: sessions, check-in codes and planner | the booker cannot check in to their own session | PASS | 8.6 |
| ST26b | System: sessions, check-in codes and planner | check-in to a session that does not exist gets its own message | PASS | 8.5 |
| ST27 | System: sessions, check-in codes and planner | check-in is refused more than 30 minutes before the start | PASS | 9.2 |
| ST28 | System: sessions, check-in codes and planner | session planner builds a 4-session plan for the accepted swap | PASS | 5.2 |
| ST29 | System: sessions, check-in codes and planner | another student cannot open the planner for someone else's swap | PASS | 64.6 |
| ST30 | System: completion, reviews, endorsements, board, chat, API | A marks the swap complete | PASS | 10.3 |
| ST31 | System: completion, reviews, endorsements, board, chat, API | B reviews A with 5 stars and endorses Guitar; A's profile shows it verified | PASS | 20.4 |
| ST32 | System: completion, reviews, endorsements, board, chat, API | a second review of the same swap is refused | PASS | 7.1 |
| ST33 | System: completion, reviews, endorsements, board, chat, API | Help board post notifies students who teach that skill | PASS | 14.3 |
| ST34 | System: completion, reviews, endorsements, board, chat, API | chat: A sends a message and B receives it through polling | PASS | 10.1 |
| ST35 | System: completion, reviews, endorsements, board, chat, API | bookmark API toggles a saved student on and off | PASS | 12 |
| ST36 | System: completion, reviews, endorsements, board, chat, API | live search API finds a skill as you type | PASS | 1.5 |
| ST37 | System: completion, reviews, endorsements, board, chat, API | assistant API answers "who can teach me excel" with Test Bravo | PASS | 8.7 |
| ST38 | System: security (OWASP-style probes) | POST without a CSRF token is rejected with 403 | PASS | 1.5 |
| ST39 | System: security (OWASP-style probes) | SQL injection in login ("' OR '1'='1") does not log in | PASS | 3.3 |
| ST40 | System: security (OWASP-style probes) | SQL injection in the browse search returns a normal page, no SQL error | PASS | 3.2 |
| ST41 | System: security (OWASP-style probes) | reflected XSS: script in the search box is escaped | PASS | 2.6 |
| ST42 | System: security (OWASP-style probes) | stored XSS: script in a bio is escaped on the profile | PASS | 12.5 |
| ST43 | System: security (OWASP-style probes) | a student is redirected away from admin pages | PASS | 1.2 |
| ST44 | System: security (OWASP-style probes) | JSON APIs return 401 when logged out | PASS | 0.8 |
| ST45 | System: security (OWASP-style probes) | assistant refuses messages over 500 characters | PASS | 6 |
| ST46 | System: security (OWASP-style probes) | passwords are never shown in page source | PASS | 6 |
| ST56 | System: credits (learn without a swap) | a new student starts with 30 welcome credits, shown in the ledger | PASS | 2.7 |
| ST57 | System: credits (learn without a swap) | A asks B for an Excel lesson paid in credits, with no skill offered back | PASS | 27.1 |
| ST58 | System: credits (learn without a swap) | a lesson costing more than the learner has cannot be booked (240 min = 40 > 30) | PASS | 12.8 |
| ST59 | System: credits (learn without a swap) | booking a 60-minute lesson holds 10 credits from the learner | PASS | 20.7 |
| ST60 | System: credits (learn without a swap) | the tutor cannot mark a paid lesson done without the learner | PASS | 9.1 |
| ST61 | System: credits (learn without a swap) | tutor checks in with the learner's code and is paid 10 credits | PASS | 14.8 |
| ST62 | System: credits (learn without a swap) | cancelling a booked lesson gives the credits back | PASS | 32.4 |
| ST63 | System: credits (learn without a swap) | with less than 10 credits a student cannot ask for a credit lesson | PASS | 74.1 |
| ST64 | System: credits (learn without a swap) | admin can give credits but cannot take more than a student has | PASS | 19.2 |
| ST65 | System: credits (learn without a swap) | welcome and admin credits cannot be redeemed for rewards | PASS | 10.1 |
| ST66 | System: credits (learn without a swap) | admin credits page shows the economy and recent activity | PASS | 3.9 |
| ST47 | System: admin and moderation | A reports B; the report appears in the admin queue | PASS | 69.4 |
| ST48 | System: admin and moderation | admin blocks B from the report; B is signed out on the next request | PASS | 13.1 |
| ST49 | System: admin and moderation | admin overview shows assistant analytics | PASS | 2.2 |
| ST50 | System: admin and moderation | leaderboard ranks Ananya (270 pts) and lists most-wanted skills | PASS | 3.7 |
| ST51 | System: admin and moderation | notifications page lists alerts and marks them all as read | PASS | 7.1 |
| ST52 | System: admin and moderation | saved page shows a bookmarked student | PASS | 15.1 |
| ST53 | System: admin and moderation | admin adds, renames and deletes a catalog skill; duplicates are refused | PASS | 35.6 |
| ST54 | System: admin and moderation | admin exchange list filters by status and offers CSV export | PASS | 1.8 |
| ST55 | System: admin and moderation | admin deletes both test students (cleanup) and they disappear | PASS | 22.3 |
