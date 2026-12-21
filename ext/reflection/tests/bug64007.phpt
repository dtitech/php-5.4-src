--TEST--
Bug #64007 (There is an ability to create instance of Closure by hand)
--FILE--
<?php
$reflection = new ReflectionClass('Closure');
try {
    $closure = $reflection->newInstanceWithoutConstructor();
    var_dump($closure);
} catch (Exception $e) {
    var_dump($e->getMessage());
}

$closure  = $reflection->newInstance();
var_dump($closure);
?>
--EXPECTF--
string(%d) "Class Closure is an internal class marked as final that cannot be instantiated without invoking its constructor"

Catchable fatal error: Instantiation of 'Closure' is not allowed in %sbug64007.php on line %d
