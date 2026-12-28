<?php
require __DIR__ . '/includes/error_page.php';
render_error(500, 'Something went wrong', 'An unexpected error occurred on the server. Please try again in a moment.');
