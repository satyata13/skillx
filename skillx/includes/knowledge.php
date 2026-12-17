<?php
/**
 * Built-in knowledge used by the SkillX Assistant and the Session Planner.
 *   SKILL_TOPICS : ordered learning path per skill (beginner -> advanced)
 *   SKILL_ALIASES: short forms students type ("py", "dsa", "ml" ...)
 *   FAQ          : how-to answers about the platform
 */

const SKILL_TOPICS = [
    'Java' => ['Setting up the JDK and writing your first program', 'Variables, data types and operators', 'Conditionals and loops', 'Methods and arrays', 'Classes, objects and constructors', 'Inheritance, polymorphism and interfaces', 'Collections: ArrayList, HashMap', 'Exceptions and file handling', 'Streams and lambdas', 'Building a small console project'],
    'Python' => ['Installing Python and using the REPL', 'Variables, strings and numbers', 'Lists, tuples and dictionaries', 'Conditionals and loops', 'Functions and modules', 'File handling and exceptions', 'Classes and objects', 'NumPy and Pandas basics', 'Writing a small automation script', 'Virtual environments and packaging'],
    'Web Development' => ['How the web works: HTTP, browsers, servers', 'HTML structure and semantic tags', 'CSS selectors, box model and layout', 'Flexbox and Grid', 'Responsive design', 'JavaScript basics and the DOM', 'Forms and validation', 'Fetch and APIs', 'PHP and MySQL back end basics', 'Deploying a small site'],
    'Data Structures & Algorithms' => ['Complexity and Big-O', 'Arrays and two pointers', 'Strings and hashing', 'Recursion and backtracking', 'Linked lists, stacks and queues', 'Binary search', 'Trees and binary search trees', 'Heaps and priority queues', 'Graphs: BFS and DFS', 'Dynamic programming patterns'],
    'C++' => ['Compiling and running C++', 'Types, operators and control flow', 'Functions and references', 'Pointers and memory', 'Classes and RAII', 'STL containers', 'STL algorithms', 'Templates', 'Competitive programming setup', 'Debugging and optimisation'],
    'UI/UX Design' => ['What UX is: users, goals and tasks', 'User research and personas', 'Information architecture and user flows', 'Wireframing', 'Visual hierarchy, type and colour', 'Design systems and components', 'Prototyping', 'Usability testing', 'Accessibility basics', 'Presenting a case study'],
    'Figma' => ['Figma interface and frames', 'Shapes, text and styles', 'Auto layout', 'Components and variants', 'Building a mobile screen', 'Prototyping and interactions', 'Design tokens and libraries', 'Handing off to developers'],
    'Video Editing' => ['Editing software and project setup', 'Cuts, trims and the timeline', 'Story and pacing', 'Transitions and B-roll', 'Audio cleanup and music', 'Colour correction', 'Titles and motion text', 'Exporting for YouTube and Reels'],
    'AutoCAD' => ['Interface, units and drawing setup', 'Lines, circles and coordinates', 'Modify tools: trim, extend, offset', 'Layers and line types', 'Dimensions and annotation', 'Blocks and attributes', 'Layouts and plotting', 'Intro to 3D modelling'],
    'Machine Learning' => ['What ML is and the types of learning', 'Python, NumPy and Pandas refresher', 'Data cleaning and visualisation', 'Linear and logistic regression', 'Train/test split and evaluation metrics', 'Decision trees and random forests', 'Clustering with k-means', 'Overfitting and regularisation', 'Intro to neural networks', 'An end-to-end mini project'],
    'SQL & Databases' => ['Relational model, tables and keys', 'SELECT, WHERE and ORDER BY', 'Aggregates and GROUP BY', 'JOINs', 'Subqueries', 'INSERT, UPDATE and DELETE', 'Normalisation to 3NF', 'Indexes and query performance', 'Transactions and ACID', 'Designing a schema for a real app'],
    'Excel & Data Analysis' => ['Cells, formulas and references', 'Cleaning data', 'IF, VLOOKUP and XLOOKUP', 'Sorting, filtering and tables', 'Pivot tables', 'Charts that tell a story', 'Conditional formatting', 'A small dashboard project'],
    'French' => ['Greetings and introductions', 'Pronunciation and the alphabet', 'Numbers, dates and time', 'Present tense of common verbs', 'Ordering food and shopping', 'Asking for directions', 'Past tense (passé composé)', 'Everyday conversation practice'],
    'German' => ['Greetings and introductions', 'Pronunciation and umlauts', 'Articles and genders', 'Present tense verbs', 'Numbers and time', 'Cases: nominative and accusative', 'Everyday situations', 'Conversation practice'],
    'Spoken English' => ['Introducing yourself with confidence', 'Pronunciation and stress', 'Everyday small talk', 'Describing experiences', 'Group discussion skills', 'Interview answers', 'Presentations', 'Fluency practice'],
    'Guitar' => ['Parts of the guitar and tuning', 'Holding the guitar and the pick', 'First open chords: E minor, A minor, D', 'Strumming patterns', 'Chord changes and G, C', 'Playing your first song', 'Barre chords', 'Fingerpicking basics'],
    'Photography' => ['Camera modes and settings', 'Exposure triangle: aperture, shutter, ISO', 'Composition rules', 'Working with natural light', 'Portraits', 'Street and event photography', 'Editing in Lightroom or Snapseed', 'Building a small portfolio'],
    'Sketching' => ['Materials and line control', 'Basic shapes and perspective', 'Light, shadow and shading', 'Proportions', 'Sketching objects from life', 'People and gesture drawing', 'Urban sketching', 'Building a sketchbook habit'],
    'Public Speaking' => ['Overcoming stage fear', 'Structuring a talk', 'Voice, pace and pauses', 'Body language and eye contact', 'Storytelling', 'Using slides well', 'Handling questions', 'Mock presentation with feedback'],
    'Resume & Interview Prep' => ['What recruiters look for', 'Writing strong bullet points', 'Projects and achievements', 'LinkedIn profile', 'Common HR questions', 'Behavioural answers with STAR', 'Technical interview approach', 'Mock interview with feedback'],
];

const SKILL_ALIASES = [
    'py' => 'Python', 'python3' => 'Python',
    'js' => 'Web Development', 'javascript' => 'Web Development', 'html' => 'Web Development', 'css' => 'Web Development', 'web dev' => 'Web Development', 'webdev' => 'Web Development', 'php' => 'Web Development', 'frontend' => 'Web Development',
    'dsa' => 'Data Structures & Algorithms', 'data structures' => 'Data Structures & Algorithms', 'algorithms' => 'Data Structures & Algorithms', 'leetcode' => 'Data Structures & Algorithms', 'cp' => 'Data Structures & Algorithms',
    'cpp' => 'C++', 'c plus plus' => 'C++',
    'ui' => 'UI/UX Design', 'ux' => 'UI/UX Design', 'ui/ux' => 'UI/UX Design', 'design' => 'UI/UX Design',
    'ml' => 'Machine Learning', 'ai' => 'Machine Learning', 'deep learning' => 'Machine Learning',
    'sql' => 'SQL & Databases', 'mysql' => 'SQL & Databases', 'dbms' => 'SQL & Databases', 'database' => 'SQL & Databases', 'databases' => 'SQL & Databases',
    'excel' => 'Excel & Data Analysis', 'spreadsheets' => 'Excel & Data Analysis', 'data analysis' => 'Excel & Data Analysis',
    'english' => 'Spoken English', 'communication' => 'Spoken English',
    'cad' => 'AutoCAD', 'editing' => 'Video Editing', 'premiere' => 'Video Editing',
    'speaking' => 'Public Speaking', 'presentation' => 'Public Speaking',
    'resume' => 'Resume & Interview Prep', 'interview' => 'Resume & Interview Prep', 'cv' => 'Resume & Interview Prep',
    'drawing' => 'Sketching', 'camera' => 'Photography',
];

/** keyword list => [answer, link label, link] */
const FAQ = [
    'credits'     => [['credit', 'credits', 'redeem', 'reward', 'wallet', 'without a swap', 'without swapping', 'pay for'], 'Credits let you learn without a swap. You start with 30. Press "Learn with credits" on a tutor\'s profile; lessons cost 10 credits an hour. You must have the full cost before a lesson can be booked, and it is held until the lesson. The tutor gets the credits when you check in, and you get them back if the lesson is cancelled. Credits you earn by teaching can be spent or redeemed for rewards.', 'Open Credits', 'credits.php'],
    'request'     => [['send request', 'request a swap', 'how to swap', 'start a swap', 'ask someone'], 'Open a student\'s profile or your Matches page and press "Request swap". Pick one skill you will teach and one you want to learn, add a short message, and send it. They get a notification straight away.', 'See your matches', 'matches.php'],
    'book'        => [['book', 'schedule', 'session', 'meeting'], 'Once a swap is accepted, go to Sessions, choose the swap, pick a time and whether it is online or on campus. SkillX blocks the slot if either of you already has a session then. You can add it to Google Calendar from the list.', 'Open Sessions', 'sessions.php'],
    'checkin'     => [['check in', 'check-in', 'checkin', 'code', 'attendance'], 'Every session has a 4-digit check-in code. The student who booked it can see the code; the other student types it in during the session. That confirms you both attended, completes the session and builds your reliability score.', 'Open Sessions', 'sessions.php'],
    'points'      => [['points', 'level', 'rank', 'leaderboard', 'xp'], 'You earn 50 points for each completed swap, 20 for each completed session and 10 for every review star you receive. Levels go Newcomer, Learner (100), Mentor (250), Expert (500) and Legend (900).', 'See the leaderboard', 'leaderboard.php'],
    'endorse'     => [['endorse', 'endorsement', 'verified', 'verify'], 'After a swap is complete you can endorse the skill your partner taught you. Endorsed skills show a "verified" mark on their profile, so others know the skill is real.', 'Your swaps', 'requests.php?tab=history'],
    'reliability' => [['reliability', 'reliable', 'no show', 'no-show'], 'Your reliability score is the share of your past sessions that were completed rather than missed or cancelled. Checking in with the session code keeps it high.', 'Open Sessions', 'sessions.php'],
    'board'       => [['board', 'post', 'help wanted', 'looking for'], 'Use the Help board to post what you want to learn and what you can give back. Everyone who teaches that skill gets notified, and they can offer a swap from your post.', 'Open the Help board', 'board.php'],
    'report'      => [['report', 'block', 'harass', 'spam', 'fake'], 'Open the student\'s profile and press the flag button. Choose a reason and describe what happened. An admin reviews it and can block the account. They are not told who reported them.', null, null],
    'profile'     => [['profile', 'photo', 'picture', 'bio', 'availability', 'free days', 'linkedin', 'github'], 'Go to your profile and choose Edit profile. You can add a photo, a bio, the days you are free and your LinkedIn or GitHub. A complete profile gets more swap requests.', 'Edit profile', 'profile.php#edit'],
    'password'    => [['password', 'forgot'], 'You can change your password at the bottom of your profile page. If you have forgotten it, ask the SkillX admin to reset your account.', 'Open profile', 'profile.php#edit'],
    'theme'       => [['dark', 'theme', 'light mode', 'night'], 'Use the moon or sun button in the top bar to switch between light and dark mode. SkillX remembers your choice on this browser.', null, null],
    'planner'     => [['plan', 'planner', 'syllabus', 'curriculum', 'what to teach', 'lesson'], 'The Session Planner builds a session-by-session teaching plan for any active swap, based on the skill and your partner\'s level. Open Swaps, then "Plan sessions" on an active swap.', 'Your active swaps', 'requests.php?tab=active'],
];
