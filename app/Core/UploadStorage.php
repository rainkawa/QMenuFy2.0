<?php

declare(strict_types=1);

namespace QMenuFy\Core;

use RuntimeException;

final class UploadStorage
{
    private const ALLOWED_AREAS = [
        'products',
        'logos',
    ];

    public static function restaurantDirectory(
        string $area,
        int $restaurantId,
        bool $create = true
    ): string {
        if (!in_array($area, self::ALLOWED_AREAS, true)) {
            throw new RuntimeException('Invalid upload storage area.');
        }

        if ($restaurantId < 1) {
            throw new RuntimeException('Invalid restaurant.');
        }

        $projectRoot = dirname(__DIR__, 2);
        $publicRoot = $projectRoot . '/public';
        $uploadsRoot = $publicRoot . '/uploads';

        if (is_link($publicRoot) || !is_dir($publicRoot)) {
            throw new RuntimeException('Public storage directory is unsafe.');
        }

        if (!is_dir($uploadsRoot)) {
            if (!$create) {
                return $uploadsRoot . '/' . $area . '/' . $restaurantId;
            }

            if (!mkdir($uploadsRoot, 0755) && !is_dir($uploadsRoot)) {
                throw new RuntimeException('Unable to create upload directory.');
            }
        }

        if (is_link($uploadsRoot) || !is_dir($uploadsRoot)) {
            throw new RuntimeException('Upload directory is unsafe.');
        }

        $areaDirectory = $uploadsRoot . '/' . $area;

        if (!is_dir($areaDirectory)) {
            if (!$create) {
                return $areaDirectory . '/' . $restaurantId;
            }

            if (
                !mkdir($areaDirectory, 0755) &&
                !is_dir($areaDirectory)
            ) {
                throw new RuntimeException('Unable to create upload area.');
            }
        }

        if (is_link($areaDirectory) || !is_dir($areaDirectory)) {
            throw new RuntimeException('Upload area is unsafe.');
        }

        $restaurantDirectory = $areaDirectory . '/' . $restaurantId;

        if (!is_dir($restaurantDirectory)) {
            if (!$create) {
                return $restaurantDirectory;
            }

            if (
                !mkdir($restaurantDirectory, 0755) &&
                !is_dir($restaurantDirectory)
            ) {
                throw new RuntimeException(
                    'Unable to create restaurant upload directory.'
                );
            }
        }

        if (
            is_link($restaurantDirectory) ||
            !is_dir($restaurantDirectory)
        ) {
            throw new RuntimeException(
                'Restaurant upload directory is unsafe.'
            );
        }

        $uploadsReal = realpath($uploadsRoot);
        $directoryReal = realpath($restaurantDirectory);

        if (
            $uploadsReal === false ||
            $directoryReal === false ||
            $directoryReal !==
                $uploadsReal . DIRECTORY_SEPARATOR
                . $area . DIRECTORY_SEPARATOR . $restaurantId
        ) {
            throw new RuntimeException(
                'Upload directory is outside the allowed storage path.'
            );
        }

        return $directoryReal;
    }
}
