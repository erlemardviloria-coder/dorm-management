<?php
namespace Tests\Unit;
use App\Domain\Payments\BankTransferPaymentMethod; use App\DTO\PaymentRequest; use DomainException; use PHPUnit\Framework\TestCase;
class PaymentMethodTest extends TestCase { public function test_bank_transfer_requires_reference():void{$this->expectException(DomainException::class);(new BankTransferPaymentMethod)->capture(new PaymentRequest(100,'bank_transfer'));} }
