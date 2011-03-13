<?php
require_once("TimerEntry.class.php");

class Timer {
	private static $firsttimer;
	
	public static function timer_loop() {
		$mtime = time();
		$ret = false;
		$prevtimer = null;
		for($timer = self::$firsttimer; $timer != null; $timer = $timer->nexttimer) {
			if($timer->getExpire() <= $mtime) {
				$timer->execute();
				$ret = true;
				if($prevtimer == null) {
					self::$firsttimer = $timer->nexttimer;
				} else {
					$prevtimer->nexttimer = $timer->nexttimer;
				}
			} else {
				$prevtimer = $timer;
			}
		}
		return $ret;
	}

	public static function timer($seconds,$class,$command,$parameter) {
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
				}
			}
		}
		return $newtimer->getID();
	}
	
	public static function kill_timer($id) {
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