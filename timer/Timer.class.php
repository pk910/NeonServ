<?php
require_once("TimerEntry.class.php");

class Timer {
	private static $firsttimer;
	
	public static function loop() {
		$mtime = time();
		$ret = false;
		$prevtimer = null;
		$execute = array();
		for($timer = self::$firsttimer; $timer != null; $timer = $timer->nexttimer) {
			if($timer->getExpire() <= $mtime) {
				$ret = true;
				if($prevtimer == null) {
					self::$firsttimer = $timer->nexttimer;
				} else {
					$prevtimer->nexttimer = $timer->nexttimer;
				}
				$execute[] = $timer;
			} else {
				$prevtimer = $timer;
			}
		}
		foreach($execute as $timer) {
			$timer->execute();
		}
		return $ret;
	}

	public static function newTimer($seconds,$class,$command,$parameter) {
		$newtimer = new TimerEntry($seconds,$class,$command,$parameter);
		$existing = true;
		while($existing) {
			$existing = false;
			$id = rand(1,999999);
			for($timer = self::$firsttimer; $timer != null; $timer = $timer->nexttimer) {
				if($timer->getID() == $id) {
					$existing = true;
					break;
				}
			}
		}
		$newtimer->setID($id);
		if(self::$firsttimer == null) {
			self::$firsttimer = $newtimer;
		} else {
			for($timer = self::$firsttimer; $timer != null; $timer = $timer->nexttimer) {
				if($timer->nexttimer == null) {
					$timer->nexttimer = $newtimer;
					break;
				}
			}
		}
		return $newtimer->getID();
	}
	
	public static function killTimer($id) {
		$prevtimer = null;
		for($timer = self::$firsttimer; $timer != null; $timer = $timer->nexttimer) {
			if($timer->getID() == $id) {
				if($prevtimer == null) {
					self::$firsttimer = $timer->nexttimer;
				} else {
					$prevtimer->nexttimer = $timer->nexttimer;
				}
				return;
			} else {
				$prevtimer = $timer;
			}
		}
	}
	
}

?>