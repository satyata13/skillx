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
| UT19 | Unit: helpers (includes/functions.php) | gcal_link() converts IST to UTC and adds the duration | PASS | 0.1 |
| UT20 | Unit: helpers (includes/functions.php) | new_checkin_code() always returns exactly 4 digits | PASS | 0.5 |
| UT21 | Unit: helpers (includes/functions.php) | status_badge() escapes its input | PASS | 0 |
| UT22 | Unit: helpers (includes/functions.php) | avatar() builds initials from first and last name | PASS | 0 |
| UT23 | Unit: helpers (includes/functions.php) | avatar() ignores a photo file that does not exist | PASS | 0 |
| UT24 | Unit: helpers (includes/functions.php) | ticket() escapes skill names | PASS | 0.1 |
| UT25 | Unit: helpers (includes/functions.php) | stars(3.6) renders 4 filled and 1 empty star | PASS | 0 |
| UT26 | Unit: helpers (includes/functions.php) | icon() falls back to a default icon for unknown names | PASS | 0 |
| UT27 | Unit: AI assistant language understanding (includes/ai.php) | normalise_text() lowercases, trims and strips punctuation | PASS | 0.1 |
| UT28 | Unit: AI assistant language understanding (includes/ai.php) | find_skills_in_text(): exact skill name | PASS | 0.9 |
| UT29 | Unit: AI assistant language understanding (includes/ai.php) | find_skills_in_text(): alias "dsa" | PASS | 0.1 |
| UT30 | Unit: AI assistant language understanding (includes/ai.php) | find_skills_in_text(): alias "py" | PASS | 0.1 |
| UT31 | Unit: AI assistant language understanding (includes/ai.php) | find_skills_in_text(): "javascript" maps to Web Development, not Java | PASS | 0.1 |
| UT32 | Unit: AI assistant language understanding (includes/ai.php) | find_skills_in_text(): one-letter typo "guitr" -> Guitar | PASS | 0.2 |
| UT33 | Unit: AI assistant language understanding (includes/ai.php) | find_skills_in_text(): "France" is not mistaken for French | PASS | 0.2 |
| UT34 | Unit: AI assistant language understanding (includes/ai.php) | find_skills_in_text(): symbols in names, "C++" | PASS | 0.1 |
| UT35 | Unit: AI assistant language understanding (includes/ai.php) | find_skills_in_text(): no skill in text returns empty | PASS | 0.2 |
| UT36 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("hello") = greeting | PASS | 0.1 |
| UT37 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("") = empty | PASS | 0 |
| UT38 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("thanks!") = thanks | PASS | 0.1 |
| UT39 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("who can teach me guitar") = find_teacher | PASS | 0.2 |
| UT40 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("I want to learn SQL") = find_teacher | PASS | 0 |
| UT41 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("suggest a swap") = matches | PASS | 0.2 |
| UT42 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("when is my next session") = next_session | PASS | 0 |
| UT43 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("any pending requests?") = pending | PASS | 0 |
| UT44 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("what should I learn next") = trending | PASS | 0 |
| UT45 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("what should i teach") = teach_advice | PASS | 0 |
| UT46 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("my points") = my_stats | PASS | 0.2 |
| UT47 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("how do points work") = faq_points | PASS | 0.3 |
| UT48 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("how to book a session") = faq_book | PASS | 0.1 |
| UT49 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("how does the check-in code work") = faq_checkin | PASS | 0.1 |
| UT50 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("how do I report a user") = faq_report | PASS | 0.3 |
| UT51 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("switch to dark mode") = faq_theme | PASS | 0.3 |
| UT52 | Unit: AI assistant language understanding (includes/ai.php) | detect_intent("what can you do") = help | PASS | 0.3 |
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
