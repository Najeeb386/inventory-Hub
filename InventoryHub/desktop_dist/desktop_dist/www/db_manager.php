<?php
function adminer_object()
{
    class AdminerCustom extends Adminer
    {
        function login($login, $password)
        {
            // Allow empty password
            return true;
        }
    }
    return new AdminerCustom;
}

include "./adminer.php";
?>