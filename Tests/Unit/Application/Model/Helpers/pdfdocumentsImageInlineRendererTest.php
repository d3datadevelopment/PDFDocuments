<?php

/**
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 *
 * https://www.d3data.de
 *
 * @copyright (C) D3 Data Development (Inh. Thomas Dartsch)
 * @author    D3 Data Development - Daniel Seifert <info@shopmodule.com>
 * @link      https://www.oxidmodule.com
 */

namespace D3\PdfDocuments\Tests\Unit\Application\Model\Helpers;

use D3\PdfDocuments\Application\Model\Helpers\pdfdocumentsImageInlineRenderer;
use D3\TestingTools\Development\CanAccessRestricted;
use OxidEsales\Eshop\Core\Registry;
use PHPUnit\Framework\TestCase;
use ReflectionException;

class pdfdocumentsImageInlineRendererTest extends TestCase
{
    use CanAccessRestricted;

    /**
     * @test
     * @covers \D3\PdfDocuments\Application\Model\Helpers\pdfdocumentsImageInlineRenderer::resolveImagePath
     * @throws ReflectionException
     */
    public function testResolveImagePathForRootRelativeShopPath(): void
    {
        $sut = oxNew(pdfdocumentsImageInlineRenderer::class);
        $expectedPath = realpath(getShopBasePath() . '/out/modules/d3PdfDocuments/out/img/pdf.svg');

        $resolvedPath = $this->callMethod(
            $sut,
            'resolveImagePath',
            ['/out/modules/d3PdfDocuments/out/img/pdf.svg']
        );

        $this->assertSame($expectedPath, $resolvedPath);
    }

    /**
     * @test
     * @covers \D3\PdfDocuments\Application\Model\Helpers\pdfdocumentsImageInlineRenderer::resolveImagePath
     * @throws ReflectionException
     */
    public function testResolveImagePathForAbsoluteFilesystemPath(): void
    {
        $sut = oxNew(pdfdocumentsImageInlineRenderer::class);
        $absolutePath = realpath(getShopBasePath() . '/out/modules/d3PdfDocuments/out/img/clogo.jpg');

        $resolvedPath = $this->callMethod(
            $sut,
            'resolveImagePath',
            [$absolutePath]
        );

        $this->assertSame($absolutePath, $resolvedPath);
    }

    /**
     * @test
     * @covers \D3\PdfDocuments\Application\Model\Helpers\pdfdocumentsImageInlineRenderer::inlineImages
     * @covers \D3\PdfDocuments\Application\Model\Helpers\pdfdocumentsImageInlineRenderer::inlineHtmlAttributeUrls
     * @covers \D3\PdfDocuments\Application\Model\Helpers\pdfdocumentsImageInlineRenderer::resolveImageDataUri
     * @covers \D3\PdfDocuments\Application\Model\Helpers\pdfdocumentsImageInlineRenderer::isPathAllowed
     * @covers \D3\PdfDocuments\Application\Model\Helpers\pdfdocumentsImageInlineRenderer::buildDataUri
     * @throws ReflectionException
     */
    public function testInlineImages(): void
    {
        $sut = oxNew(pdfdocumentsImageInlineRenderer::class);
        $assetPath = '/out/modules/d3PdfDocuments/out/img/pdf.svg';

        $html = sprintf('<page backimg="%1$s"><img src="%1$s"></page>', $assetPath);

        $result = $this->callMethod(
            $sut,
            'inlineImages',
            [$html]
        );

        $this->assertStringNotContainsString($assetPath, $result);
        $this->assertStringContainsString('backimg="data:', $result);
        $this->assertStringContainsString('<img src="data:', $result);
    }

    /** @test @covers \\D3\\PdfDocuments\\Application\\Model\\Helpers\\pdfdocumentsImageInlineRenderer::inlineImages */
    public function testInlineImagesLeavesEmptyDataAndUnresolvableUrlsUntouched(): void
    {
        $sut = oxNew(pdfdocumentsImageInlineRenderer::class);
        $html = '<img src=""><img src="data:image/png;base64,abc"><img src="https://outside.example/image.png">';

        $this->assertSame($html, $sut->inlineImages($html));
    }

    /**
     * @test
     * @covers \D3\PdfDocuments\Application\Model\Helpers\pdfdocumentsImageInlineRenderer::inlineImages
     * @covers \D3\PdfDocuments\Application\Model\Helpers\pdfdocumentsImageInlineRenderer::inlineHtmlAttributeUrls
     * @covers \D3\PdfDocuments\Application\Model\Helpers\pdfdocumentsImageInlineRenderer::resolveImageDataUri
     * @covers \D3\PdfDocuments\Application\Model\Helpers\pdfdocumentsImageInlineRenderer::isPathAllowed
     * @covers \D3\PdfDocuments\Application\Model\Helpers\pdfdocumentsImageInlineRenderer::buildDataUri
     */
    public function testInlineImagesUsesGeneratedImageAfterInitialMiss(): void
    {
        $assetPath = realpath(getShopBasePath() . '/out/modules/d3PdfDocuments/out/img/pdf.svg');
        $sut = new class($assetPath) extends pdfdocumentsImageInlineRenderer {
            private int $resolveCalls = 0;

            public function __construct(private string $assetPath)
            {
            }

            protected function resolveImagePath(string $src): ?string
            {
                return ++$this->resolveCalls === 1 ? null : $this->assetPath;
            }

            protected function tryGenerateMissingImage(string $src): void
            {
                // Simulate the generator successfully creating the image.
            }
        };

        $this->assertStringContainsString('src="data:', $sut->inlineImages('<img src="generated-image">'));
    }

    /** @test @covers \\D3\\PdfDocuments\\Application\\Model\\Helpers\\pdfdocumentsImageInlineRenderer::resolveImagePath */
    public function testResolveImagePathForSameHostUrl(): void
    {
        $sut = oxNew(pdfdocumentsImageInlineRenderer::class);
        $path = '/out/modules/d3PdfDocuments/out/img/pdf.svg';

        $this->assertSame(
            realpath(getShopBasePath() . $path),
            $this->callMethod($sut, 'resolveImagePath', ['https://'.parse_url(Registry::getConfig()->getConfigParam('sShopURL'), PHP_URL_HOST).$path])
        );
    }

    /** @test @covers \\D3\\PdfDocuments\\Application\\Model\\Helpers\\pdfdocumentsImageInlineRenderer::isInsideDirectory */
    public function testDirectoryBoundaryDoesNotMatchSiblingPrefix(): void
    {
        $sut = oxNew(pdfdocumentsImageInlineRenderer::class);

        $this->assertTrue($this->callMethod($sut, 'isInsideDirectory', ['/assets/image.png', '/assets']));
        $this->assertFalse($this->callMethod($sut, 'isInsideDirectory', ['/assets-copy/image.png', '/assets']));
    }

    /** @test @covers \\D3\\PdfDocuments\\Application\\Model\\Helpers\\pdfdocumentsImageInlineRenderer::resolveImagePath */
    public function testResolveImagePathForRelativeShopAssetAndExternalUrl(): void
    {
        $sut = oxNew(pdfdocumentsImageInlineRenderer::class);
        $path = 'out/modules/d3PdfDocuments/out/img/pdf.svg';

        $this->assertSame(realpath(getShopBasePath() . $path), $this->callMethod($sut, 'resolveImagePath', [$path]));
        $this->assertNull($this->callMethod($sut, 'resolveImagePath', ['https://outside.example/image.png']));
    }

    /** @test @covers \\D3\\PdfDocuments\\Application\\Model\\Helpers\\pdfdocumentsImageInlineRenderer::getAllowedAssetRoots */
    public function testAllowedAssetRootsIncludeShopAndVendorDirectories(): void
    {
        $sut = oxNew(pdfdocumentsImageInlineRenderer::class);
        $roots = $this->callMethod($sut, 'getAllowedAssetRoots');

        $this->assertSame(rtrim(getShopBasePath(), DIRECTORY_SEPARATOR), $roots[0]);
        $this->assertSame(dirname(rtrim(getShopBasePath(), DIRECTORY_SEPARATOR)) . DIRECTORY_SEPARATOR . 'vendor', $roots[1]);
    }

    /** @test @covers \D3\PdfDocuments\Application\Model\Helpers\pdfdocumentsImageInlineRenderer::isPathAllowed */
    public function testPathAllowListAcceptsShopFilesAndRejectsMissingFiles(): void
    {
        $sut = oxNew(pdfdocumentsImageInlineRenderer::class);
        $shopFile = realpath(getShopBasePath() . '/out/modules/d3PdfDocuments/out/img/pdf.svg');

        $this->assertTrue($this->callMethod($sut, 'isPathAllowed', [$shopFile]));
        $this->assertFalse($this->callMethod($sut, 'isPathAllowed', [getShopBasePath() . '/missing-image.png']));
    }

    /** @test @covers \D3\PdfDocuments\Application\Model\Helpers\pdfdocumentsImageInlineRenderer::isPathAllowed */
    public function testPathAllowListSkipsMissingRootsAndRejectsFilesOutsideRoots(): void
    {
        $temporaryFile = tempnam(sys_get_temp_dir(), 'pdfdocuments-');
        $this->assertNotFalse($temporaryFile);

        try {
            $sut = new class extends pdfdocumentsImageInlineRenderer {
                protected function getAllowedAssetRoots(): array
                {
                    return [sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'missing-root', sys_get_temp_dir()];
                }
            };

            $this->assertTrue($this->callMethod($sut, 'isPathAllowed', [$temporaryFile]));

            $sutWithNoMatchingRoots = new class extends pdfdocumentsImageInlineRenderer {
                protected function getAllowedAssetRoots(): array
                {
                    return [getShopBasePath() . DIRECTORY_SEPARATOR . 'missing-root'];
                }
            };
            $this->assertFalse($this->callMethod($sutWithNoMatchingRoots, 'isPathAllowed', [$temporaryFile]));
        } finally {
            unlink($temporaryFile);
        }
    }

    /** @test @covers \\D3\\PdfDocuments\\Application\\Model\\Helpers\\pdfdocumentsImageInlineRenderer::buildDataUri */
    public function testBuildDataUriEncodesFileContents(): void
    {
        $sut = oxNew(pdfdocumentsImageInlineRenderer::class);
        $path = getShopBasePath() . '/out/modules/d3PdfDocuments/out/img/pdf.svg';
        $expected = 'data:' . mime_content_type($path) . ';base64,' . base64_encode(file_get_contents($path));

        $this->assertSame($expected, $this->callMethod($sut, 'buildDataUri', [$path]));
    }
}
