<?php

namespace AltDesign\AltAkismet\Akismet;

/**
 * The calls to Akismet's REST API, in one place so that they can be swapped out in tests.
 */
class Client
{
    const HOST = 'rest.akismet.com';

    /**
     * Ask Akismet whether the key is valid for this site.
     */
    public function verifyKey($key, string $blog): bool
    {
        $response = $this->post(
            '/1.1/verify-key',
            'key='.$key.'&blog='.urlencode($blog),
            'WordPress/4.4.1 | Akismet/3.1.7'
        );

        return 'valid' == $response;
    }

    /**
     * Ask Akismet whether a submission is spam.
     *
     * @param  array  $data  blog, user_ip, user_agent, referrer, permalink, comment_type,
     *                       comment_author, comment_author_email and comment_content
     */
    public function isSpam($apiKey, array $data): bool
    {
        $request = 'api_key='.urlencode((string) $apiKey). // Required
            '&blog='.urlencode($data['blog']). // Required
            '&user_ip='.urlencode($data['user_ip']). // Required
            '&user_agent='.urlencode($data['user_agent']).
            '&referrer='.urlencode($data['referrer']).
            '&permalink='.urlencode($data['permalink']).
            '&comment_type='.urlencode($data['comment_type']).
            '&comment_author='.urlencode((string) $data['comment_author']).
            '&comment_author_email='.urlencode((string) $data['comment_author_email']).
            '&comment_content='.urlencode((string) $data['comment_content']);

        return $this->post('/1.1/comment-check', $request, 'Alt Akismet 1.0.0 | Akismet/3.1.7') == 'true';
    }

    /**
     * The body of Akismet's answer, or an empty string when it could not be reached.
     */
    protected function post(string $path, string $request, string $userAgent): string
    {
        $content_length = strlen($request);
        $http_request = "POST $path HTTP/1.0\r\n";
        $http_request .= 'Host: '.self::HOST."\r\n";
        $http_request .= "Content-Type: application/x-www-form-urlencoded\r\n";
        $http_request .= "Content-Length: {$content_length}\r\n";
        $http_request .= "User-Agent: {$userAgent}\r\n";
        $http_request .= "\r\n";
        $http_request .= $request;
        $response = '';

        if (false != ($fs = @fsockopen('ssl://'.self::HOST, 443, $errno, $errstr, 10))) {
            fwrite($fs, $http_request);
            while (! feof($fs)) {
                $response .= fgets($fs, 1160); // One TCP-IP packet
            }
            fclose($fs);
        }

        return explode("\r\n\r\n", $response, 2)[1] ?? '';
    }
}
