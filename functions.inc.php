<?php
 //FUNCTIONS PRECOMPILER
 
 class functions {
  var $functions,$main;
  
  function functions($main) {
   $this->main = $main;
   //Load a functions class
   $this->functions = $this->create(false);
  }
  
  function rehash($silent=false) {
   $func=$this->create(true,$silent);
   if($func) {
    $this->functions->destroy();
    $this->functions = $func;
   }
  }
  
  function create($rehash, $silent=false) {
   //------- PRECOMPILER ---------
   $file = "functions.pre.php";
   $dir = "cmd_include";
   $tmp = "tmp";
   $precompiler="Precompiled file for one-time include usage. (".date("m.d.Y H:i:s").")\nPRECOMPILER v.0.0.1 by pk910\nThis file is a part of NeonServ!";
   $delfile = false; //delete output file
   //-----------------------------
   $start=microtime(true);
   $this->main->debug("PRECOMPILE ".$file."\n");
   $fh = fopen($file, "r");
   $maincode = fread($fh, filesize($file));
   fclose($fh);
   $class = rand(10000,99999);
   while(class_exists("functions_".$class)) {
    $class = rand(10000,99999);
   }
   $maincode = str_replace('{$_NAME}',"functions_".$class,$maincode);
   $maincode = str_replace('{$_PRECOMPILER}',$precompiler,$maincode);
   preg_match_all('&{\$_INCLUDE (.*)}&i', $maincode, $treffer, PREG_OFFSET_CAPTURE);
   $matches=$treffer[0];
   for($i=0;$i<count($matches);$i++) {
    $content="";
    if(file_exists($treffer[1][$i][0])) {
     $content=file_get_contents($treffer[1][$i][0]);
     $content = str_replace("<"."?php","",$content);
     $content = str_replace("?".">","",$content);
    }
    $maincode = str_replace($matches[$i][0],$content,$maincode);
   }
   preg_match_all('&{\$_DEFINE (.*) "(.*)"}&i', $maincode, $treffer, PREG_OFFSET_CAPTURE);
   $matches=$treffer[0];
   for($i=0;$i<count($matches);$i++) {
    $maincode = str_replace($matches[$i][0],"",$maincode);
   }
   for($i=0;$i<count($treffer[1]);$i++) {
    $definitions[$treffer[1][$i][0]] = $treffer[2][$i][0];
   }
   foreach($definitions as $def => $val) {
    $maincode = str_replace('{$_'.$def.'}',$val,$maincode);
    preg_match_all('&{\$_'.$def.'(( "(.*)"| (.*))*)}&i', $maincode, $treffer, PREG_OFFSET_CAPTURE);
    for($i=0;$i<count($treffer[0]);$i++) {
     $mycode=$val;
     $params=$treffer[1][$i][0];
     $opentag=false;
     $escape=false;
     $p=-1;
     $par=array();
     $str="";
     for($j=0;$j<strlen($params);$j++) {
      if($params[$j] == " " && !$opentag && !$escape) {
       if($p>=0) $par[$p]=$str;
       $p++;
       $str="";
      } else if($params[$j] == "\"" && !$escape) {
       if($opentag) {
        $opentag=false;
       } else {
        $opentag=true;
       }
       $str=$str.$params[$j];
      } else if($params[$j] == "\\" && !$escape) {
       $escape=true;
      } else {
       $escape=false;
       $str=$str.$params[$j];
      }
     }
     $par[$p]=$str;
     for($j=0;$j<count($par);$j++) {
      $mycode=str_replace("\$".($j+1),$par[$j],$mycode);
     }
     $maincode = str_replace($treffer[0][$i][0],$mycode,$maincode);
    }
   }
   if(!$silent) $this->main->debug(" class name: functions_".$class."\n");
   if(!$silent) $this->main->debug(" import commands...\n");
   $dh = opendir($dir);
   $total=0;
   $totalanz=0;
   $imports="";
   $commands="";
   while (($file = readdir($dh)) !== false) {
    if (preg_match("/cmd_([a-zA-Z0-9_]+).php/", $file, $matches)>0) {
     $fh = fopen($dir.(WIN32 ? "\\" : "/").$file, "r");
     $code = fread($fh, filesize($dir.(WIN32 ? "\\" : "/").$file));
     fclose($fh);
     $code = str_replace("<"."?php","",$code);
     $code = str_replace("?".">","",$code);
     $exp=explode(".",$file);
     $total=$total + filesize($dir.(WIN32 ? "\\" : "/").$file);
     $totalanz++;
     preg_match_all('&\$_COMMAND(.*)&i', $code, $treffer, PREG_OFFSET_CAPTURE);
     $matches=$treffer[0];
     for($i=0;$i<count($matches);$i++) {
      $content="";
      $commands.="\$this->register_cmd".$treffer[1][$i][0]."\n";
      $code = str_replace($matches[$i][0],"",$code);
     }
     if(!$silent) $this->main->debug("  import ".$exp[0]." - ".convert(filesize($dir.(WIN32 ? "\\" : "/").$file))."\n");
     if(@file_exists(PHP_BINARY)) {
      $content = @shell_exec(PHP_BINARY." -l ".$dir.(WIN32 ? "\\" : "/").$file);
      if(substr($content,0,strlen("No syntax errors detected")) != "No syntax errors detected") {
       if($silent) $this->main->debug("ERROR: ".$file); 
       $this->main->debug("\n\n--- ERROR START ---\n".$content,"error");
       $this->main->debug("\n--- ERROR END ---\n\nERROR EXIT\n\n\n","error");
       if($rehash) return false;
       die();
      } else {
       if(!$silent) echo"   ".$content;
      }
     } else {
      if(!$silent) $this->main->debug("can't find php binary. bypassing syntax check...\n","warning");
     }
     $imports.=$code."\n";
    }
   }
   closedir($dh);
   $this->main->debug(" imported ".$totalanz." cmd's - ".convert($total)."\n");
   $maincode = str_replace('{$_IMPORTS}',$imports,$maincode);
   $maincode = str_replace('{$_COMMANDS}',$commands,$maincode);
   $this->main->stats['size2']=strlen($maincode);
   $this->main->stats['code2']=count(explode("\n",$maincode));
   $this->main->debug(" total source size: ".convert(strlen($maincode))."\n");
   $fp = fopen($tmp.(WIN32 ? "\\" : "/")."functions_".$class.".tmp.php", 'w');
   fwrite($fp, $maincode);
   fclose($fp);
   $this->main->debug(" include precompiled file...");
   require($tmp.(WIN32 ? "\\" : "/")."functions_".$class.".tmp.php");
   $this->main->debug(" done.\n");
   $classname = "functions_".$class;
   $this->main->debug(" loading new class...");
   $newclass = new $classname($this->main);
   $this->main->debug(" done.\n");
   if($delfile) {
    if(!$silent) $this->main->debug(" remove temponary files...");
    //unlink($tmp.(WIN32 ? "\\" : "/")."functions_".$class.".tmp.php");
    if(!$silent) $this->main->debug(" done.\n");
   }
   $stop=microtime(true);
   $time = $stop - $start;
   $this->main->debug("PRECOMPILER finished in ".$time." seconds.\n");
   return $newclass;
  }
  
 }
 
?>
