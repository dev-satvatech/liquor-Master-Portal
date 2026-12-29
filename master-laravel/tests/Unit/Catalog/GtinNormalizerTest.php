<?php

namespace Tests\Unit\Catalog;

use App\Services\Catalog\GtinNormalizer;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class GtinNormalizerTest extends TestCase
{
    #[TestWith(['036000291452', '00036000291452'], 'UPC-A')]
    #[TestWith(['0 36000 29145 2', '00036000291452'], 'printed with spaces')]
    #[TestWith(['0-36000-29145-2', '00036000291452'], 'printed with hyphens')]
    #[TestWith(['0036000291452', '00036000291452'], 'UPC-A as EAN-13')]
    #[TestWith(['4006381333931', '04006381333931'], 'EAN-13')]
    #[TestWith(['96385074', '00000096385074'], 'EAN-8')]
    #[TestWith(['10036000291459', '10036000291459'], 'GTIN-14')]
    #[TestWith(['200000000011', '00200000000011'], 'test UPC of ProductSeeder.php')]
    #[TestWith(['04252614', '00042100005264'], 'UPC-E ending in 1')]
    #[TestWith(['01234505', '00012000003455'], 'UPC-E ending in 0')]
    #[TestWith(['01234531', '00012300000451'], 'UPC-E ending in 3')]
    #[TestWith(['01234543', '00012340000053'], 'UPC-E ending in 4')]
    #[TestWith(['01234565', '00012345000065'], 'UPC-E ending in 6')]
    public function test_valid_codes_become_a_gtin14(string $code, string $expected): void
    {
        $this->assertSame($expected, (new GtinNormalizer)->normalize($code));
    }

    #[TestWith(['036000291453'], 'wrong check digit')]
    #[TestWith(['063000291452'], 'two digits swapped')]
    #[TestWith(['01234560'], 'UPC-E with a wrong check digit')]
    #[TestWith(['03600029145'], 'check digit left out')]
    #[TestWith(['123456'], 'too short')]
    #[TestWith(['123456789012345'], 'too long')]
    #[TestWith(['000000000000'], 'only zeros')]
    #[TestWith(['00000000'], 'only zeros as UPC-E')]
    #[TestWith(['03600029145X'], 'letter')]
    #[TestWith(['٠٣٦٠٠٠٢٩١٤٥٢'], 'digits of another script')]
    #[TestWith([''], 'empty')]
    public function test_other_codes_are_refused(string $code): void
    {
        $this->assertNull((new GtinNormalizer)->normalize($code));
    }

    #[TestWith(['03600029145', '2'])]
    #[TestWith(['400638133393', '1'])]
    #[TestWith(['20000000001', '1'])]
    #[TestWith(['0', '0'])]
    public function test_check_digit(string $body, string $expected): void
    {
        $this->assertSame($expected, (new GtinNormalizer)->checkDigit($body));
    }
}
