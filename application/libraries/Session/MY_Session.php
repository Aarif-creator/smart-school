<?php

defined('BASEPATH') OR exit('No direct script access allowed');

class MY_Session extends CI_Session
{
    /**
     * Skip starting a PHP session on static-asset requests (e.g. theme.css or missing .css/.js/.img 404s).
     * Reverse proxies like Nginx/Cloudways strip Cookie headers on static extensions, which otherwise
     * causes CodeIgniter to issue a fresh empty ci_session Set-Cookie and overwrite the user's login.
     */
    public function __construct(array $params = array())
    {
        $uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
        if (preg_match('/\.(css|js|png|jpe?g|gif|webp|avif|bmp|ico|svg|woff2?|ttf|eot|map)(\?.*)?$/i', $uri)) {
            if (!isset($_SESSION)) {
                $_SESSION = array();
            }
            $this->userdata =& $_SESSION;
            return;
        }

        parent::__construct($params);
    }
}
