<?php

namespace App\Support;

use Carbon\Carbon;

class DateFormatter
{
	private string $timestamp;
	private Carbon $carbon;

	public function __construct($timestamp) {
		if ($timestamp instanceof \Carbon\Carbon || $timestamp instanceof \DateTimeInterface) {
			$timestamp = $timestamp->format('Y-m-d H:i:s');
		} elseif (is_numeric($timestamp)) {
			$timestamp = date('Y-m-d H:i:s', (int)$timestamp);
		}

		if (empty($timestamp) || $timestamp === "0" || $timestamp === "0000-00-00 00:00:00" || $timestamp === "0000-00-00") {
			$timestamp = now()->toDateTimeString();
		}
		$this->timestamp = (string)$timestamp;
		try {
			$this->carbon = (new Carbon($timestamp))->locale(app()->getLocale());
		} catch (\Exception $e) {
			$this->carbon = now()->locale(app()->getLocale());
		}
	}

	public function getIso()
	{
		return $this->carbon->isoFormat('LLLL');
	}

	public function getTimeAgo()
	{
		return $this->carbon->shortAbsoluteDiffForHumans();
	}

	public function getCalendar()
	{
		return $this->carbon->format('F, Y');
	}

	public function getFormatted()
	{
		return $this->carbon->format('d M Y, H:i');
	}

	public function getDate()
	{
		return $this->carbon->format('d M, Y');
	}

	public function getGeneric()
	{
		return $this->carbon->format('Y-m-d');
	}

	public function getTimestamp()
	{
		return $this->timestamp;
	}

	public function isGt(Carbon $timeObject)
	{
		return $this->carbon->gt($timeObject);
	}

	public function isPast()
	{
		return $this->carbon->isPast();
	}

	public function getRemainingHours()
	{
		return floor(max(1, now()->diffInHours(Carbon::parse($this->getTimestamp()))));
	}

	public function getTime()
	{
		return $this->carbon->format('H:i');
	}

	public function isToday()
	{
		return $this->carbon->isToday();
	}

	public function isYesterday()
	{
		return $this->carbon->isYesterday();
	}

	public function isThisWeek()
	{
		return $this->carbon->isCurrentWeek();
	}

	public function isThisMonth()
	{
		return $this->carbon->isCurrentMonth();
	}
}
