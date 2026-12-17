<?php
// ---------------------------------------------------------------
// SkillX Assistant settings
//
// The assistant works fully offline with its built-in engine.
// To let it answer open questions with Google Gemini as well:
//   1. Get a free API key at https://aistudio.google.com/app/apikey
//   2. Paste it between the two quotes below, for example:
//        $geminiKey = 'AIzaSyB1...your-key...';
//      Keep both quotes and the semicolon. Leave it as '' to stay offline.
//   3. Log in as admin and open "AI status" to check the connection.
// ---------------------------------------------------------------
$geminiKey = '';

define('GEMINI_API_KEY', trim((string)(getenv('GEMINI_API_KEY') ?: $geminiKey)));
define('GEMINI_MODEL', 'gemini-flash-latest');   // Google's alias for its current Flash model
define('GEMINI_FALLBACK_MODEL', 'gemini-flash-lite-latest');  // used when the main model is busy
define('GEMINI_TIMEOUT', 20);                    // seconds before falling back to built-in answers
