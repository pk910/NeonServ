<?php

class language {
 var $lang;
 
 function add($lang,$ident,$text) {
  $this->lang[$lang][$ident]=$text;
 }
 
 function output($lang,$ident,$args,$chan = false) {
  $text = $this->lang[$lang][$ident];
  if(!$text) $text = $this->lang[LANG_COM][$ident];
  for($i=0;$i<count($args);$i++) {
   $text=str_replace("%s".($i+1),$args[$i],$text);
  }
  $text = vsprintf($text,$args);
  return $text;
 }
 
 function new_lang($lang,$name,$tag) {
  $this->lang[$lang]["name"]=$name;
  $this->lang[$lang]["tag"]=$tag;
 }
 
 function exists($lang,$ident) {
  if($this->lang[$lang][$ident]) return true;
  return false;
 }
 
}

?>