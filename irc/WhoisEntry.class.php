<?php

class WhoisEntry {
	public $nextentry;
	public $id,$type;
	
	//method call
	public $targetclass;
	public $targetmethod;
	public $params;
	
	//Type 1
	public $getAuthUser;
	public $found;
	
	//Type2
	public $channel;
	
	//Type3
	public $auth;
}

?>