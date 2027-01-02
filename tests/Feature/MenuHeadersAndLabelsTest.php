<?php

namespace TakiElias\Tablar\Tests\Feature;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use TakiElias\Tablar\Helpers\MenuItemHelper;
use TakiElias\Tablar\TablarServiceProvider;

class MenuHeadersAndLabelsTest extends TestCase
{
    private const SIDEBARS = ['combo', 'fluid-vertical', 'vertical', 'vertical-right', 'vertical-transparent'];

    private const BARS = ['boxed', 'condensed', 'fluid', 'horizontal', 'navbar-overlap', 'navbar-sticky', 'rtl'];

    protected function getPackageProviders($app): array
    {
        return [TablarServiceProvider::class];
    }

    public static function layouts(): array
    {
        return array_combine($all = [...self::SIDEBARS, ...self::BARS], array_map(fn ($layout) => [$layout], $all));
    }

    #[DataProvider('layouts')]
    public function test_labels_show_at_every_level(string $layout): void
    {
        $page = $this->page($layout, [
            ['text' => 'Link', 'url' => 'a', 'label' => 'L1', 'label_color' => 'green'],
            ['text' => 'Menu', 'label' => 'L2', 'submenu' => [
                ['text' => 'Link', 'url' => 'b', 'label' => 'L3', 'label_color' => 'red'],
                ['text' => 'Menu', 'label' => 'L4', 'submenu' => [
                    ['text' => 'Link', 'url' => 'c', 'label' => 'L5'],
                    ['text' => 'Menu', 'label' => 'L6', 'submenu' => [
                        ['text' => 'Link', 'url' => 'd', 'label' => '<b>L7</b>'],
                    ]],
                ]],
            ]],
        ]);

        $badges = $page->query('//a//span[contains(@class, "badge")]');

        $this->assertSame(['L1', 'L2', 'L3', 'L4', 'L5', 'L6', '<b>L7</b>'], $this->texts($badges));
        $this->assertStringContainsString('bg-green text-dark', $badges[0]->getAttribute('class'));
        $this->assertStringContainsString('bg-primary text-primary-fg', $badges[1]->getAttribute('class'));
        $this->assertStringContainsString('bg-red text-white', $badges[2]->getAttribute('class'));
    }

    #[DataProvider('layouts')]
    public function test_headers_show_as_text_at_every_level(string $layout): void
    {
        $page = $this->page($layout, [
            'Plain',
            ['text' => 'Link', 'url' => 'a'],
            ['header' => 'Named', 'classes' => 'text-red', 'id' => 'named'],
            ['text' => 'Menu', 'submenu' => [
                ['header' => true, 'text' => 'Second'],
                ['text' => 'Menu', 'submenu' => [
                    ['header' => 'Third'],
                    ['text' => 'Menu', 'submenu' => [
                        ['header' => 'Fourth'],
                        ['text' => 'Link', 'url' => 'b'],
                    ]],
                ]],
            ]],
        ]);

        $top = $page->query('//li[contains(@class, "subheader")]');

        $this->assertSame(['Plain', 'Named'], $this->texts($top));
        $this->assertSame('named', $top[1]->getAttribute('id'));
        $this->assertStringContainsString('text-red', $top[1]->getAttribute('class'));
        $this->assertSame(['Second', 'Third', 'Fourth'], $this->texts($page->query('//div[contains(@class, "dropdown-header")]')));

        foreach ($top as $header) {
            $this->assertSame(in_array($layout, self::BARS), str_contains($header->getAttribute('class'), 'd-md-none'));
        }
    }

    public function test_a_header_follows_can_and_goes_when_nothing_is_left_below_it(): void
    {
        Gate::define('yes', fn () => true);
        Gate::define('no', fn () => false);
        $this->actingAs(new User);

        $page = $this->page('vertical', [
            ['header' => 'Shown', 'can' => 'yes'],
            ['text' => 'Link', 'url' => 'a'],
            ['header' => 'Denied', 'can' => 'no'],
            ['text' => 'Link', 'url' => 'b'],
            ['header' => 'Nothing below'],
            ['text' => 'Link', 'url' => 'c', 'can' => 'no'],
            ['header' => 'Also shown'],
            ['text' => 'Menu', 'submenu' => [
                ['header' => 'Nothing below'],
                ['text' => 'Link', 'url' => 'd', 'can' => 'no'],
                ['header' => 'Inside'],
                ['text' => 'Link', 'url' => 'e'],
            ]],
            ['header' => 'Last'],
        ]);

        $this->assertSame(['Shown', 'Also shown'], $this->texts($page->query('//li[contains(@class, "subheader")]')));
        $this->assertSame(['Inside'], $this->texts($page->query('//div[contains(@class, "dropdown-header")]')));
    }

    public function test_target_works_inside_a_submenu(): void
    {
        $page = $this->page('vertical', [
            ['text' => 'Menu', 'submenu' => [
                ['text' => 'Docs', 'url' => 'https://example.com', 'target' => '_blank'],
                ['text' => 'Home', 'url' => '/'],
            ]],
        ]);

        $links = $page->query('//a[@href and contains(@class, "dropdown-item")][not(@data-bs-toggle)]');
        $menuLinks = array_values(array_filter(iterator_to_array($links), fn ($link) => in_array(trim($link->textContent), ['Docs', 'Home'])));

        $this->assertSame('_blank', $menuLinks[0]->getAttribute('target'));
        $this->assertFalse($menuLinks[1]->hasAttribute('target'));
    }

    public function test_header_text(): void
    {
        $this->assertSame('A', MenuItemHelper::headerText('A'));
        $this->assertSame('A', MenuItemHelper::headerText(['header' => 'A']));
        $this->assertSame('A', MenuItemHelper::headerText(['header' => true, 'text' => 'A']));
        $this->assertNull(MenuItemHelper::headerText(['header' => true]));
        $this->assertNull(MenuItemHelper::headerText(['text' => 'A', 'url' => '/']));
    }

    private function page(string $layout, array $menu): DOMXPath
    {
        config(['tablar.layout' => $layout, 'tablar.menu' => $menu, 'tablar.use_route_url' => false]);
        $this->withoutVite();

        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="utf-8">'.Blade::render("@extends('tablar::page')"));

        return new DOMXPath($document);
    }

    private function texts(iterable $nodes): array
    {
        return array_map(fn (DOMElement $node) => trim($node->textContent), iterator_to_array($nodes, false));
    }
}
