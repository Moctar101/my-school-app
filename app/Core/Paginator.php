<?php
declare(strict_types=1);

namespace App\Core;

final class Paginator
{
    public int $page;
    public int $perPage;
    public int $total;
    public int $pages;

    public function __construct(int $total, int $perPage = 25, ?int $page = null)
    {
        $this->total = max(0, $total);
        $this->perPage = max(1, min(200, $perPage));
        $this->pages = max(1, (int) ceil($this->total / $this->perPage));
        $p = $page ?? (isset($_GET['page']) && ctype_digit((string) $_GET['page']) ? (int) $_GET['page'] : 1);
        $this->page = max(1, min($this->pages, $p));
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }

    /** رابط لصفحة مع الإبقاء على بقية معاملات البحث */
    public function link(int $page): string
    {
        $q = $_GET;
        $q['page'] = $page;
        $q = array_filter($q, static fn($v) => is_string($v) && $v !== '');
        return url(current_path(), $q);
    }

    public function from(): int
    {
        return $this->total === 0 ? 0 : $this->offset() + 1;
    }

    public function to(): int
    {
        return min($this->total, $this->offset() + $this->perPage);
    }
}
