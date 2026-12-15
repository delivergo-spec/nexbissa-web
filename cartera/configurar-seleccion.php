<?php
http_response_code(404);
header('X-Robots-Tag: noindex, nofollow');
echo '<!doctype html><meta charset="utf-8"><title>No encontrado</title><p>No encontrado.</p>';
