<?php

if (!defined('BASEPATH'))
    exit('No direct script access allowed');
class Role
{


    private $CI;

    public $student_login_prefix = "std";
    public $parent_login_prefix = "parent";
    public $teacher_login_prefix = "teacher";
    public $librarian_login_prefix = "librarian";
    public $accountant_login_prefix = "accountant";


    public function __construct()
    {
        $this->CI = &get_instance();
    }

    public function get_random_password($chars_min = 6, $chars_max = 8, $use_upper_case = false, $include_numbers = false, $include_special_chars = false)
    {
        $length = random_int((int) $chars_min, (int) $chars_max);
        $selection = 'aeuoyibcdfghjklmnpqrstvwxz';
        if ($include_numbers) {
            $selection .= "1234567890";
        }
        if ($include_special_chars) {
            $selection .= "!@\"#$%&[]{}?|";
        }

        $password = "";
        $max_idx = strlen($selection) - 1;
        for ($i = 0; $i < $length; $i++) {
            $char = $selection[random_int(0, $max_idx)];
            $current_letter = $use_upper_case ? (random_int(0, 1) ? strtoupper($char) : $char) : $char;
            $password .= $current_letter;
        }
        return $password;
    }
}
