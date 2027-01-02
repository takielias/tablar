<?php

namespace TakiElias\Tablar\Helpers;

/**
 * TODO: On the future, all menu items should have a type property. We can use
 * the type property to easy distinguish the item type and avoid guessing it by
 * they properties.
 */
class MenuItemHelper
{
    /**
     * Check if a menu item is a header.
     *
     * @param  mixed  $item
     * @return bool
     */
    public static function isHeader($item)
    {
        return is_string($item) || isset($item['header']);
    }

    /**
     * Get the text of a header, or null when the item is not a header. A header
     * is a string, `'header' => 'Text'` or `'header' => true` with a text.
     */
    public static function headerText(mixed $item): ?string
    {
        if (is_string($item)) {
            return $item ?: null;
        }

        if (empty($item['header'])) {
            return null;
        }

        return is_string($item['header']) ? $item['header'] : ($item['text'] ?? null);
    }

    /**
     * Remove the headers that have no link or submenu below them.
     */
    public static function withoutEmptyHeaders(array $items): array
    {
        $kept = [];
        $hasItemBelow = false;

        foreach (array_reverse($items) as $item) {
            $isHeader = self::headerText($item) !== null;

            if (! $isHeader || $hasItemBelow) {
                array_unshift($kept, $item);
            }

            $hasItemBelow = ! $isHeader && ($hasItemBelow || self::isLink($item) || self::isSubmenu($item));
        }

        return $kept;
    }

    /**
     * Check if a menu item is a link.
     *
     * @param  mixed  $item
     * @return bool
     */
    public static function isLink($item)
    {
        return isset($item['text']) &&
               (isset($item['url']) || isset($item['route']));
    }

    /**
     * Check if a menu item is a submenu.
     *
     * @param  mixed  $item
     * @return bool
     */
    public static function isSubmenu($item)
    {
        return isset($item['text'], $item['submenu']) &&
               is_array($item['submenu']);
    }

    /**
     * Check if a menu item is a legacy search bar.
     *
     * @param  mixed  $item
     * @return bool
     */
    public static function isLegacySearch($item)
    {
        return isset($item['text'], $item['search']) &&
               $item['search'];
    }

    /**
     * Check if a menu item is allowed to be shown (not restricted).
     *
     * @param  mixed  $item
     * @return bool
     */
    public static function isAllowed($item)
    {
        return $item && empty($item['restricted']);
    }
}
