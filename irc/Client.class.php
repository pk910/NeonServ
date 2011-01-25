<?php

class Client {
	private $socket;
	
	public function connect($settings) {
		print_r($settings);
		if($settings['bind'])
			$options = array('socket' => array('bindto' => $this->settings['bind'].":0"));
		else
			$options = array();
		$context = stream_context_create($options);
		$sock = stream_socket_client(($settings['ssl'] ? 'ssl://' : '').$settings['server'].':'.$settings['port'], $errno, $errstr, 3, STREAM_CLIENT_CONNECT, $context);
		if($sock) {
			stream_set_blocking($sock,0);
			$this->socket = $sock;
		} else {
			echo $errstr;
		}
	}
	
	public function connected() {
		if($this->socket == null) return false;
		$read = array($this->socket);
		$write= null;
		$except=null;
		$n=stream_select($read, $write, $except, 0);
		if($n === FALSE || feof($this->socket)) {
			$this->socket = false;
			return false;
		}
		return true;
	}
	
	public function recv() {
		$read = array($this->socket);
		$write= null;
		$except=null;
		$n=stream_select($read, $write, $except, 0);
		if($n === FALSE || feof($this->socket)) {
			$this->socket = false;
			return null;
		} elseif($n > 0) {
			$line = @fgets($this->socket);
			$line=trim($line);
			if(!empty($line)) {
				echo"[recv] ".$line."\n";
				return $line;
			}
		}
		return null;
	}
	
	public function send($line, $newline = "\r\n") {
		if($this->socket == null) return;
		echo"[send] ".$line."\n";
		fwrite($this->socket,$line.$newline);
	}
}

?>