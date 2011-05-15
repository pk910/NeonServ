<?php

class Client {
	private $socket;
	private $traffic = array("in" => 0, "out" => 0);
	
	public function connect($settings) {
		if($settings['bind'])
			$options = array('socket' => array('bindto' => $settings['bind'].":0"));
		else
			$options = array();
		$context = stream_context_create($options);
		$sock = stream_socket_client(($settings['ssl'] ? 'ssl://' : '').$settings['server'].':'.$settings['port'], $errno, $errstr, 3, STREAM_CLIENT_CONNECT, $context);
		if($sock) {
			stream_set_blocking($sock,0);
			$this->socket = $sock;
		}
	}
	
	public function connected() {
		if($this->socket == null) return false;
		$read = array($this->socket);
		$write= null;
		$except=null;
		$n=@stream_select($read, $write, $except, 0);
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
		$n=@stream_select($read, $write, $except, 0);
		if($n === FALSE || feof($this->socket)) {
			$this->socket = false;
			return null;
		} elseif($n > 0) {
			$lines = array();
			while(($line = @fgets($this->socket)) != null) {
				$line=trim($line);
				if(!empty($line)) {
					if(DEBUG_RAW) echo"[recv] ".$line."\n";
					$this->traffic['in'] += strlen($line);
					$lines[] = $line;
					if(count($lines) >= 20 && !HIPHOP_BUILD) break;
				}
			}
			return implode("\n",$lines);
		}
		return null;
	}
	
	public function send($line, $newline = "\r\n") {
		if($this->socket == null) return;
		if(DEBUG_RAW) echo"[send] ".$line."\n";
		$this->traffic['out'] += strlen($line);
		fwrite($this->socket,$line.$newline);
	}
	
	public function getTraffic() {
		return $this->traffic;
	}
}

?>