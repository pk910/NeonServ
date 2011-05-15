<?php
$workingdir = str_replace('//','/',dirname(__FILE__).'/');
$hiphop = "";

$dh = opendir($workingdir."../cmd");
while (($file = readdir($dh)) !== false) {
	if(preg_match("/cmd_([a-zA-Z]+).class.php/", $file)) {
		$exp = explode(".",$file);
		$hiphop .= "require_once(\"cmd/".$exp[0].".class.php\"); ".$exp[0]."::init();\n";
	}
}
closedir($dh);

$dh = opendir($workingdir."../bots");
while (($file = readdir($dh)) !== false) {
	if(preg_match("/([a-zA-Z]+).class.php/", $file)) {
		$exp = explode(".",$file);
		$hiphop .= "require_once(\"bots/".$exp[0].".class.php\");\n";
	}
}
closedir($dh);

$fp = fopen($workingdir."../hiphop.inc.php", "w");
fwrite($fp,$hiphop);
fclose($fp);

?>