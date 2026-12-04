<?php
/**
 * Pure-PHP Lightweight Compatibility Shim for WHMCS Illuminate\Database\Capsule\Manager.
 * Translates WHMCS tbl* table queries cleanly to Booston Billing PDO Database calls.
 */

namespace Illuminate\Database\Capsule {

use App\Core\Database;

if (!class_exists(Manager::class)) {
    final class Manager
    {
        public static function table(string $table): QueryShim
        {
            return new QueryShim($table);
        }

        public static function raw(string $expr): RawExpr
        {
            return new RawExpr($expr);
        }

        public static function connection(): self
        {
            return new self();
        }
    }

    final class RawExpr
    {
        public function __construct(public string $expr) {}
        public function __toString(): string { return $this->expr; }
    }

    final class QueryShim
    {
        private string $table;
        private array $columns = ['*'];
        private array $joins = [];
        private array $wheres = [];
        private array $bindings = [];
        private array $orders = [];
        private ?int $limitVal = null;

        private const TABLE_MAP = [
            'tblclients'         => 'clients',
            'tblhosting'         => 'hosting_services',
            'tbldomains'         => 'domains',
            'tblproducts'        => 'products',
            'tblproductgroups'   => 'product_groups',
            'tblservers'         => 'servers',
            'tblservergroupsrel' => 'server_groups',
            'tblinvoices'        => 'invoices',
            'tblinvoiceitems'    => 'invoice_items',
            'tblaccounts'        => 'transactions',
            'tbltickets'         => 'tickets',
            'tblticketreplies'   => 'ticket_replies',
            'tblorders'          => 'orders',
            'tblconfiguration'   => 'settings',
            'tblcurrencies'      => 'currencies',
            'tblemails'          => 'email_logs',
            'tblactivitylog'     => 'activity_logs',
        ];

        private const COL_MAP = [
            'userid'      => 'client_id',
            'packageid'   => 'product_id',
            'server'      => 'server_id',
            'servertype'  => 'server_module',
            'billingcycle'=> 'billing_cycle',
            'nextduedate' => 'next_due_date',
            'ipaddress'   => 'ip_address',
            'accesshash'  => 'api_token_enc',
            'secure'      => 'use_ssl',
            'firstname'   => 'first_name',
            'lastname'    => 'last_name',
            'companyname' => 'company_name',
            'phonenumber' => 'phone',
            'setting'     => 'setting_key',
            'value'       => 'setting_value',
        ];

        public function __construct(string $table)
        {
            $clean = preg_replace('/[^a-z0-9_]/i', '', strtolower($table));
            $this->table = self::TABLE_MAP[$clean] ?? $clean;
        }

        private function mapCol(string $col): string
        {
            if (str_contains($col, '.')) {
                [$tbl, $c] = explode('.', $col, 2);
                $tbl = self::TABLE_MAP[strtolower($tbl)] ?? $tbl;
                $c = self::COL_MAP[strtolower($c)] ?? $c;
                return "{$tbl}.{$c}";
            }
            return self::COL_MAP[strtolower($col)] ?? $col;
        }

        public function select($cols = ['*']): self
        {
            $list = is_array($cols) ? $cols : func_get_args();
            $this->columns = array_map(fn($c) => $c instanceof RawExpr ? (string) $c : $this->mapCol((string) $c), $list);
            return $this;
        }

        public function join(string $table, string $first, string $op, string $second): self
        {
            $t = self::TABLE_MAP[strtolower($table)] ?? $table;
            $this->joins[] = "INNER JOIN `{$t}` ON " . $this->mapCol($first) . " {$op} " . $this->mapCol($second);
            return $this;
        }

        public function leftJoin(string $table, string $first, string $op, string $second): self
        {
            $t = self::TABLE_MAP[strtolower($table)] ?? $table;
            $this->joins[] = "LEFT JOIN `{$t}` ON " . $this->mapCol($first) . " {$op} " . $this->mapCol($second);
            return $this;
        }

        public function where($col, $op = null, $val = null): self
        {
            if (is_callable($col)) {
                $col($this);
                return $this;
            }
            if (func_num_args() === 2) {
                $val = $op;
                $op = '=';
            }
            $c = $this->mapCol((string) $col);
            $param = 'p' . count($this->bindings);
            $this->wheres[] = "{$c} {$op} :{$param}";
            $this->bindings[$param] = $val;
            return $this;
        }

        public function orWhere($col, $op = null, $val = null): self
        {
            if (func_num_args() === 2) {
                $val = $op;
                $op = '=';
            }
            $c = $this->mapCol((string) $col);
            $param = 'p' . count($this->bindings);
            $prefix = empty($this->wheres) ? '' : 'OR ';
            $this->wheres[] = "{$prefix}{$c} {$op} :{$param}";
            $this->bindings[$param] = $val;
            return $this;
        }

        public function whereNull(string $col): self
        {
            $this->wheres[] = $this->mapCol($col) . ' IS NULL';
            return $this;
        }

        public function orderBy(string $col, string $dir = 'asc'): self
        {
            $d = strtoupper($dir) === 'DESC' ? 'DESC' : 'ASC';
            $this->orders[] = $this->mapCol($col) . " {$d}";
            return $this;
        }

        public function limit(int $n): self
        {
            $this->limitVal = $n;
            return $this;
        }

        private function buildWhere(): string
        {
            if (empty($this->wheres)) {
                return '';
            }
            $parts = [];
            foreach ($this->wheres as $i => $w) {
                if ($i > 0 && !str_starts_with($w, 'OR ')) {
                    $parts[] = 'AND ' . $w;
                } else {
                    $parts[] = $w;
                }
            }
            return ' WHERE ' . implode(' ', $parts);
        }

        public function get($cols = null): array
        {
            if ($cols !== null) {
                $this->select($cols);
            }
            $sql = 'SELECT ' . implode(', ', $this->columns) . " FROM `{$this->table}`"
                . ($this->joins ? ' ' . implode(' ', $this->joins) : '')
                . $this->buildWhere()
                . ($this->orders ? ' ORDER BY ' . implode(', ', $this->orders) : '')
                . ($this->limitVal !== null ? ' LIMIT ' . $this->limitVal : '');
            try {
                $rows = Database::fetchAll($sql, $this->bindings);
                return array_map(static fn($r) => (object) $r, $rows);
            } catch (\Throwable) {
                return [];
            }
        }

        public function first($cols = null): ?object
        {
            $this->limit(1);
            $rows = $this->get($cols);
            return $rows[0] ?? null;
        }

        public function value(string $col)
        {
            $row = $this->first([$col]);
            $mapped = $this->mapCol($col);
            return $row ? ($row->$mapped ?? null) : null;
        }

        public function count(): int
        {
            $sql = "SELECT COUNT(*) FROM `{$this->table}`" . $this->buildWhere();
            try {
                return (int) Database::fetchColumn($sql, $this->bindings);
            } catch (\Throwable) {
                return 0;
            }
        }

        public function update(array $values): int
        {
            $sets = [];
            $params = $this->bindings;
            foreach ($values as $k => $v) {
                $c = $this->mapCol((string) $k);
                if ($v instanceof RawExpr) {
                    $sets[] = "{$c} = " . (string) $v;
                } else {
                    $pk = 'u_' . count($params);
                    $sets[] = "{$c} = :{$pk}";
                    $params[$pk] = $v;
                }
            }
            $sql = "UPDATE `{$this->table}` SET " . implode(', ', $sets) . $this->buildWhere();
            try {
                Database::execute($sql, $params);
                return 1;
            } catch (\Throwable) {
                return 0;
            }
        }

        public function insert(array $values): bool
        {
            $cols = [];
            $phs = [];
            $params = [];
            foreach ($values as $k => $v) {
                $cols[] = '`' . $this->mapCol((string) $k) . '`';
                $pk = 'i_' . count($params);
                $phs[] = ":{$pk}";
                $params[$pk] = $v;
            }
            $sql = "INSERT INTO `{$this->table}` (" . implode(', ', $cols) . ') VALUES (' . implode(', ', $phs) . ')';
            try {
                Database::execute($sql, $params);
                return true;
            } catch (\Throwable) {
                return false;
            }
        }

        public function insertGetId(array $values): int
        {
            return $this->insert($values) ? (int) Database::lastInsertId() : 0;
        }

        public function delete(): int
        {
            $sql = "DELETE FROM `{$this->table}`" . $this->buildWhere();
            try {
                Database::execute($sql, $this->bindings);
                return 1;
            } catch (\Throwable) {
                return 0;
            }
        }
    }
}
}

namespace WHMCS\Database {
    if (!class_exists(Capsule::class)) {
        final class Capsule extends \Illuminate\Database\Capsule\Manager {}
    }
}

namespace WHMCS {
    if (!class_exists(ClientArea::class)) {
        final class ClientArea
        {
            public function isLoggedIn(): bool
            {
                return \App\Core\Auth::checkClient();
            }
        }
    }
}

namespace WHMCS\Domain\Registrar {
    if (!class_exists(Domain::class)) {
        final class Domain
        {
            public array $data = [];
            public function __call(string $name, array $args): self
            {
                $this->data[$name] = $args[0] ?? true;
                return $this;
            }
        }
    }
}
