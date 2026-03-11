<?php

// --------- Helpers ---------
function send_json(int $status, $payload): void
{
	http_response_code($status);
	echo json_encode($payload, JSON_UNESCAPED_UNICODE);
	exit();
}