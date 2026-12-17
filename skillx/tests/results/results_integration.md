| ID | Suite | Test | Result | ms |
|---|---|---|---|---|
| IT01 | Integration: matching, points, reliability (PHP + MySQL) | find_matches(Garv) ranks two-way matches first (Priya, Rohan) | PASS | 0.6 |
| IT02 | Integration: matching, points, reliability (PHP + MySQL) | find_matches() reports shared free days (Garv and Priya: Wed, Sat) | PASS | 0.9 |
| IT03 | Integration: matching, points, reliability (PHP + MySQL) | find_matches() never returns blocked students | PASS | 1.2 |
| IT04 | Integration: matching, points, reliability (PHP + MySQL) | find_matches() for a student with no skills is empty | PASS | 0.7 |
| IT05 | Integration: matching, points, reliability (PHP + MySQL) | user_points(Ananya) = 2 swaps x50 + 4 sessions x20 + 9 stars x10 = 270 | PASS | 0.4 |
| IT06 | Integration: matching, points, reliability (PHP + MySQL) | user_points(Garv) = 0 with no completed activity | PASS | 0.4 |
| IT07 | Integration: matching, points, reliability (PHP + MySQL) | user_rating(Ananya) = 4.5 from 2 reviews | PASS | 0.1 |
| IT08 | Integration: matching, points, reliability (PHP + MySQL) | reliability(Arnav) = 2 done / (2 done + 1 missed) = 67% | PASS | 0.1 |
| IT09 | Integration: matching, points, reliability (PHP + MySQL) | reliability() is null for a student with no past sessions | PASS | 0.1 |
| IT10 | Integration: matching, points, reliability (PHP + MySQL) | profile_completeness(Garv) = 83% and the first missing item is the photo | PASS | 0.1 |
| IT11 | Integration: matching, points, reliability (PHP + MySQL) | endorsement_counts(Ananya) = 1 endorsement for Web Development | PASS | 0.1 |
| IT12 | Integration: matching, points, reliability (PHP + MySQL) | notify() adds an unread notification | PASS | 0.8 |
| IT13 | Integration: matching, points, reliability (PHP + MySQL) | pending_requests_count(Garv) = 2 (Priya swap, Kabir credit lesson) | PASS | 0.1 |
| IT14 | Integration: matching, points, reliability (PHP + MySQL) | foreign keys cascade: deleting a student removes their skills and requests | PASS | 3.5 |
| IT15 | Integration: matching, points, reliability (PHP + MySQL) | unique constraint stops the same review being saved twice | PASS | 0.4 |
| IT16 | Integration: AI assistant answers from live data | assistant: "who can teach me python" names Arnav and links a swap request | PASS | 1.6 |
| IT17 | Integration: AI assistant answers from live data | assistant: answers include shared free days | PASS | 0.6 |
| IT18 | Integration: AI assistant answers from live data | assistant: skill nobody teaches points to the Help board | PASS | 0.5 |
| IT19 | Integration: AI assistant answers from live data | assistant: "teach me origami" (unknown skill) asks which skill | PASS | 0.2 |
| IT20 | Integration: AI assistant answers from live data | assistant: next session lists Rohan | PASS | 0.6 |
| IT21 | Integration: AI assistant answers from live data | assistant: pending requests lists Priya | PASS | 0.5 |
| IT22 | Integration: AI assistant answers from live data | assistant: suggest a swap returns two-way partners | PASS | 0.7 |
| IT23 | Integration: AI assistant answers from live data | assistant: trending lists French as most wanted | PASS | 0.3 |
| IT24 | Integration: AI assistant answers from live data | assistant: my points reports Newcomer for Garv | PASS | 1 |
| IT25 | Integration: AI assistant answers from live data | assistant: unknown question with no API key falls back politely | PASS | 0.8 |
| IT26 | Integration: AI assistant answers from live data | assistant: SQL injection text is treated as plain text | PASS | 0.7 |
| IT27 | Integration: credits (hold, pay, refund, redeem) | seed data: Rohan has 40 (earned 10), Ishaan 5 with 15 held | PASS | 0.5 |
| IT28 | Integration: credits (hold, pay, refund, redeem) | ledger integrity: every student's balance equals the sum of their transactions | PASS | 0.1 |
| IT29 | Integration: credits (hold, pay, refund, redeem) | booking a lesson the learner cannot afford holds nothing (minimum before a session) | PASS | 1.5 |
| IT30 | Integration: credits (hold, pay, refund, redeem) | with enough credits the cost is held at booking | PASS | 2.4 |
| IT31 | Integration: credits (hold, pay, refund, redeem) | holding the same lesson twice is refused | PASS | 0.2 |
| IT32 | Integration: credits (hold, pay, refund, redeem) | check-in pays the tutor exactly once | PASS | 1.5 |
| IT33 | Integration: credits (hold, pay, refund, redeem) | a paid lesson cannot then be refunded | PASS | 0.3 |
| IT34 | Integration: credits (hold, pay, refund, redeem) | cancelling a held lesson refunds the learner exactly once | PASS | 2.6 |
| IT35 | Integration: credits (hold, pay, refund, redeem) | credit_move() never lets a balance go below zero | PASS | 0.3 |
| IT36 | Integration: credits (hold, pay, refund, redeem) | swap sessions are never charged or paid | PASS | 0.4 |
| IT37 | Integration: credits (hold, pay, refund, redeem) | only earned credits can be redeemed: Ishaan (no teaching) is refused | PASS | 0.4 |
| IT38 | Integration: credits (hold, pay, refund, redeem) | Rohan redeems a certificate (40): credits taken, request pending | PASS | 3.4 |
| IT39 | Integration: credits (hold, pay, refund, redeem) | admin rejects the reward: credits come back, and it cannot be decided twice | PASS | 1.8 |
| IT40 | Integration: credits (hold, pay, refund, redeem) | an unknown reward is refused | PASS | 0 |
| IT41 | Integration: credits (hold, pay, refund, redeem) | ledger integrity still holds after every test above | PASS | 0.1 |
| IT42 | Integration: credits (hold, pay, refund, redeem) | assistant: "my credits" reports the balance and links to Credits | PASS | 1.1 |
