<?php namespace App\DTO; use DateTimeInterface; final readonly class DateRange { public function __construct(public DateTimeInterface $from,public DateTimeInterface $to){} }
