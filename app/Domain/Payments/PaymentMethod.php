<?php
namespace App\Domain\Payments;
use App\DTO\PaymentRequest; use DomainException;
abstract class PaymentMethod { public function capture(PaymentRequest $data):void{if($data->amountCents<=0)throw new DomainException('Payment must be positive.');$this->verify($data);} abstract protected function verify(PaymentRequest $data):void; }
