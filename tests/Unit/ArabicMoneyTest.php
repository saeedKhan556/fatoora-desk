<?php

namespace Tests\Unit;

use App\Services\ArabicMoney;
use PHPUnit\Framework\TestCase;

class ArabicMoneyTest extends TestCase
{
    public function test_real_invoice_total(): void
    {
        $this->assertSame(
            'فقط تسعة وثلاثون ألفاً وخمسة وستون ريالاً سعودياً وخمسون هللة لا غير',
            ArabicMoney::sar('39065.50')
        );
    }

    public function test_riyal_noun_forms(): void
    {
        $this->assertSame('فقط ريال سعودي واحد لا غير', ArabicMoney::sar(1));
        $this->assertSame('فقط ريالان سعوديان لا غير', ArabicMoney::sar(2));
        $this->assertSame('فقط ثلاثة ريالات سعودية لا غير', ArabicMoney::sar(3));
        $this->assertSame('فقط أحد عشر ريالاً سعودياً لا غير', ArabicMoney::sar(11));
        $this->assertSame('فقط مائتا ريال سعودي لا غير', ArabicMoney::sar(200));
    }

    public function test_thousands_and_millions(): void
    {
        $this->assertSame('فقط أحد عشر ألف ريال سعودي لا غير', ArabicMoney::sar(11000));
        $this->assertSame('فقط مائتا ألف ريال سعودي لا غير', ArabicMoney::sar(200000));
        $this->assertSame('فقط مليونان وخمسمائة ألف ريال سعودي لا غير', ArabicMoney::sar(2500000));
    }

    public function test_halalas_use_feminine_forms(): void
    {
        $this->assertSame('فقط هللة واحدة لا غير', ArabicMoney::sar(0.01));
        $this->assertSame('فقط هللتان لا غير', ArabicMoney::sar(0.02));
        $this->assertSame('فقط خمس وعشرون هللة لا غير', ArabicMoney::sar(0.25));
    }

    public function test_zero_and_negative_return_empty_string(): void
    {
        $this->assertSame('', ArabicMoney::sar(0));
        $this->assertSame('', ArabicMoney::sar(-5));
    }
}