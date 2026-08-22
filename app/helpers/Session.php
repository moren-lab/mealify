<?php
// app/helpers/Session.php
class Session {
    public static function start() {
        if(session_status() == PHP_SESSION_NONE) session_start();
    }

    public static function set($key, $val) {
        self::start();
        $_SESSION[$key] = $val;
    }

    public static function get($key) {
        self::start();
        return $_SESSION[$key] ?? null;
    }

    public static function remove($key) {
        self::start();
        unset($_SESSION[$key]);
    }

    public static function destroy() {
        self::start();
        session_unset();
        session_destroy();
    }
}
