<?php
require_once __DIR__ . '/Version.php';
$response = Version::response(getenv('RENDER_GIT_COMMIT'));
http_response_code($response['status']);
foreach ($response['headers'] as $name => $value) {
	header($name . ': ' . $value);
}
echo $response['body'];
?>
