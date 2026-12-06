<?php
/**
 * Pure-PHP Lightweight Compatibility Shim for WHMCS Illuminate\Database\Capsule\Manager.
 * Translates WHMCS tbl* table queries cleanly to Booston Billing PDO Database calls.
 */

namespace Illuminate\Database\Capsule {

use App\Core\Database;

if (!class_exists(Manager::class)) {
    class Manager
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

        public static function schema(): SchemaShim
        {
            return new SchemaShim();
        }
    }

    final class SchemaShim
    {
        private function sanitizeIdent(string $name): string
        {
            return preg_replace('/[^a-z0-9_]/i', '', $name) ?: 'unknown';
        }

        public function hasTable(string $table): bool
        {
            $t = $this->sanitizeIdent($table);
            try {
                $row = Database::fetchOne('SHOW TABLES LIKE :t', ['t' => $t]);
                return !empty($row);
            } catch (\Throwable) {
                return false;
            }
        }

        public function hasColumn(string $table, string $column): bool
        {
            $t = $this->sanitizeIdent($table);
            $c = $this->sanitizeIdent($column);
            try {
                $row = Database::fetchOne("SHOW COLUMNS FROM `{$t}` LIKE :c", ['c' => $c]);
                return !empty($row);
            } catch (\Throwable) {
                return false;
            }
        }

        public function create(string $table, callable $callback): void
        {
            $t = $this->sanitizeIdent($table);
            $bp = new BlueprintShim();
            $callback($bp);
            $sql = $bp->toCreateSql($t);
            if ($sql !== '') {
                Database::execute($sql);
            }
        }

        public function table(string $table, callable $callback): void
        {
            $t = $this->sanitizeIdent($table);
            $bp = new BlueprintShim();
            $callback($bp);
            foreach ($bp->toAlterSqlList($t) as $sql) {
                Database::execute($sql);
            }
        }

        public function dropIfExists(string $table): void
        {
            $t = $this->sanitizeIdent($table);
            Database::execute("DROP TABLE IF EXISTS `{$t}`");
        }
    }

    final class BlueprintShim
    {
        /** @var array<int, array<string, mixed>> */
        private array $columns = [];
        /** @var array<int, string> */
        private array $constraints = [];

        private function addCol(string $name, string $sqlType): self
        {
            $clean = preg_replace('/[^a-z0-9_]/i', '', $name) ?: 'col';
            $this->columns[] = ['name' => $clean, 'type' => $sqlType, 'nullable' => false, 'default' => null, 'hasDefault' => false];
            return $this;
        }

        public function increments(string $col): self { return $this->addCol($col, 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY'); }
        public function bigIncrements(string $col): self { return $this->addCol($col, 'BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY'); }
        public function integer(string $col): self { return $this->addCol($col, 'INT'); }
        public function bigInteger(string $col): self { return $this->addCol($col, 'BIGINT'); }
        public function tinyInteger(string $col): self { return $this->addCol($col, 'TINYINT'); }
        public function boolean(string $col): self { return $this->addCol($col, 'TINYINT(1)'); }
        public function string(string $col, int $length = 255): self { return $this->addCol($col, "VARCHAR({$length})"); }
        public function text(string $col): self { return $this->addCol($col, 'TEXT'); }
        public function longText(string $col): self { return $this->addCol($col, 'LONGTEXT'); }
        public function decimal(string $col, int $precision = 10, int $scale = 2): self { return $this->addCol($col, "DECIMAL({$precision},{$scale})"); }
        public function float(string $col): self { return $this->addCol($col, 'DOUBLE'); }
        public function date(string $col): self { return $this->addCol($col, 'DATE'); }
        public function dateTime(string $col): self { return $this->addCol($col, 'DATETIME'); }
        public function timestamp(string $col): self { return $this->addCol($col, 'TIMESTAMP'); }
        public function timestamps(): self
        {
            $this->addCol('created_at', 'TIMESTAMP NULL DEFAULT NULL');
            $this->addCol('updated_at', 'TIMESTAMP NULL DEFAULT NULL');
            return $this;
        }

        public function nullable(bool $val = true): self
        {
            if (!empty($this->columns)) {
                $this->columns[array_key_last($this->columns)]['nullable'] = $val;
            }
            return $this;
        }

        public function default(mixed $val): self
        {
            if (!empty($this->columns)) {
                $idx = array_key_last($this->columns);
                $this->columns[$idx]['hasDefault'] = true;
                $this->columns[$idx]['default'] = $val;
            }
            return $this;
        }

        public function unsigned(): self { return $this; }

        public function primary(string|array $cols): self
        {
            $list = is_array($cols) ? $cols : [$cols];
            $quoted = implode(', ', array_map(static fn($c) => '`' . preg_replace('/[^a-z0-9_]/i', '', (string) $c) . '`', $list));
            if ($quoted !== '') {
                $this->constraints[] = "PRIMARY KEY ({$quoted})";
            }
            return $this;
        }

        public function index(string|array $cols, ?string $name = null): self
        {
            $list = is_array($cols) ? $cols : [$cols];
            $clean = array_map(static fn($c) => preg_replace('/[^a-z0-9_]/i', '', (string) $c), $list);
            $idxName = $name ? preg_replace('/[^a-z0-9_]/i', '', $name) : ('idx_' . implode('_', $clean));
            $quoted = implode(', ', array_map(static fn($c) => "`{$c}`", $clean));
            if ($quoted !== '') {
                $this->constraints[] = "INDEX `{$idxName}` ({$quoted})";
            }
            return $this;
        }

        public function unique(string|array $cols, ?string $name = null): self
        {
            $list = is_array($cols) ? $cols : [$cols];
            $clean = array_map(static fn($c) => preg_replace('/[^a-z0-9_]/i', '', (string) $c), $list);
            $idxName = $name ? preg_replace('/[^a-z0-9_]/i', '', $name) : ('uniq_' . implode('_', $clean));
            $quoted = implode(', ', array_map(static fn($c) => "`{$c}`", $clean));
            if ($quoted !== '') {
                $this->constraints[] = "UNIQUE KEY `{$idxName}` ({$quoted})";
            }
            return $this;
        }

        private function colDefSql(array $c): string
        {
            $sql = "`{$c['name']}` {$c['type']}";
            if (!str_contains($c['type'], 'PRIMARY KEY') && !str_contains($c['type'], 'NULL')) {
                $sql .= $c['nullable'] ? ' NULL' : ' NOT NULL';
            }
            if (!empty($c['hasDefault'])) {
                $d = $c['default'];
                if ($d === null) {
                    $sql .= ' DEFAULT NULL';
                } elseif (is_bool($d)) {
                    $sql .= ' DEFAULT ' . ($d ? '1' : '0');
                } elseif (is_int($d) || is_float($d)) {
                    $sql .= ' DEFAULT ' . $d;
                } else {
                    $sql .= " DEFAULT '" . str_replace("'", "''", (string) $d) . "'";
                }
            }
            return $sql;
        }

        public function toCreateSql(string $table): string
        {
            if (empty($this->columns)) {
                return '';
            }
            $defs = array_map([$this, 'colDefSql'], $this->columns);
            foreach ($this->constraints as $con) {
                $defs[] = $con;
            }
            return "CREATE TABLE IF NOT EXISTS `{$table}` (" . implode(', ', $defs) . ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        }

        public function toAlterSqlList(string $table): array
        {
            $out = [];
            foreach ($this->columns as $c) {
                $out[] = "ALTER TABLE `{$table}` ADD COLUMN " . $this->colDefSql($c);
            }
            return $out;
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
            'currency'    => 'currency_id',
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

namespace WHMCS\Config {
    if (!class_exists(Setting::class)) {
        final class Setting
        {
            public static function getValue(string $key, mixed $default = ''): string
            {
                $map = ['SystemURL' => 'system_url', 'CompanyName' => 'company_name', 'Domain' => 'domain'];
                $k = $map[$key] ?? strtolower($key);
                return \App\Core\Settings::get($k, (string) $default);
            }
        }
    }
}

namespace Carbon {
    if (!class_exists(Carbon::class)) {
        final class Carbon extends \DateTimeImmutable
        {
            public static function now(\DateTimeZone|string|null $tz = null): self
            {
                $zone = is_string($tz) ? new \DateTimeZone($tz) : $tz;
                return new self('now', $zone);
            }
            public function toDateTimeString(): string
            {
                return $this->format('Y-m-d H:i:s');
            }
            public function toDateString(): string
            {
                return $this->format('Y-m-d');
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

namespace {
    if (!function_exists('libxml_use_internal_errors')) {
        function libxml_use_internal_errors(?bool $use_errors = null): bool
        {
            return true;
        }
    }
    if (!function_exists('libxml_clear_errors')) {
        function libxml_clear_errors(): void
        {
        }
    }

    if (!class_exists('SimpleXMLElement', false)) {
        class SimpleXMLElement implements \IteratorAggregate, \Countable, \ArrayAccess
        {
            private string $_tag = '';
            private array $_attrs = [];
            private array $_children = [];
            private string $_text = '';

            public function __construct(string $data = '')
            {
                if ($data === '') {
                    return;
                }
                $parsed = self::parseRoot($data);
                if ($parsed === null) {
                    throw new \Exception('String could not be parsed as XML');
                }
                $this->_tag = $parsed->_tag;
                $this->_attrs = $parsed->_attrs;
                $this->_children = $parsed->_children;
                $this->_text = $parsed->_text;
            }

            public static function parseRoot(string $xml): ?self
            {
                $xml = trim($xml);
                if ($xml === '' || !str_contains($xml, '<')) {
                    return null;
                }
                $xml = preg_replace('/<\?xml[\s\S]*?\?>/i', '', $xml) ?? $xml;
                $xml = preg_replace('/<!--[\s\S]*?-->/', '', $xml) ?? $xml;
                $xml = trim($xml);

                $tokens = preg_split(
                    '/(<!\[CDATA\[[\s\S]*?\]\]>|<[^>]+>)/',
                    $xml,
                    -1,
                    PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY
                );
                if (!is_array($tokens)) {
                    return null;
                }

                $stack = [];
                $root = null;

                foreach ($tokens as $tok) {
                    if (str_starts_with($tok, '<![CDATA[')) {
                        $cdata = substr($tok, 9, -3);
                        if (!empty($stack)) {
                            $stack[count($stack) - 1]->_text .= $cdata;
                        }
                        continue;
                    }
                    if (str_starts_with($tok, '</')) {
                        if (!empty($stack)) {
                            array_pop($stack);
                        }
                        continue;
                    }
                    if (str_starts_with($tok, '<')) {
                        if (str_starts_with($tok, '<?') || str_starts_with($tok, '<!')) {
                            continue;
                        }
                        $selfClose = str_ends_with(rtrim($tok), '/>');
                        $inner = trim(substr($tok, 1, $selfClose ? -2 : -1));
                        if (!preg_match('/^([a-zA-Z_][a-zA-Z0-9_:-]*)(.*)$/s', $inner, $m)) {
                            continue;
                        }
                        $node = new self('');
                        $node->_tag = $m[1];
                        $node->_attrs = [];
                        $node->_children = [];
                        $node->_text = '';
                        $attrStr = $m[2];
                        if ($attrStr !== '' && preg_match_all('/([a-zA-Z_][a-zA-Z0-9_:-]*)\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/s', $attrStr, $am, PREG_SET_ORDER)) {
                            foreach ($am as $pair) {
                                $val = $pair[2] !== '' ? $pair[2] : ($pair[3] ?? '');
                                $node->_attrs[$pair[1]] = html_entity_decode($val, ENT_QUOTES | ENT_XML1, 'UTF-8');
                            }
                        }
                        if (empty($stack)) {
                            if ($root === null) {
                                $root = $node;
                            }
                        } else {
                            $stack[count($stack) - 1]->_children[] = $node;
                        }
                        if (!$selfClose) {
                            $stack[] = $node;
                        }
                        continue;
                    }
                    if (!empty($stack)) {
                        $stack[count($stack) - 1]->_text .= html_entity_decode($tok, ENT_QUOTES | ENT_XML1, 'UTF-8');
                    }
                }
                return $root;
            }

            public function getName(): string
            {
                return $this->_tag;
            }

            public function attributes(): \Traversable
            {
                return new \ArrayIterator($this->_attrs);
            }

            public function children(): \Traversable
            {
                foreach ($this->_children as $child) {
                    yield $child->_tag => $child;
                }
            }

            public function getIterator(): \Traversable
            {
                return $this->children();
            }

            public function count(): int
            {
                return count($this->_children);
            }

            public function __get(string $name): mixed
            {
                foreach ($this->_children as $child) {
                    if ($child->_tag === $name) {
                        return $child;
                    }
                }
                return null;
            }

            public function __isset(string $name): bool
            {
                foreach ($this->_children as $child) {
                    if ($child->_tag === $name) {
                        return true;
                    }
                }
                return false;
            }

            public function offsetExists(mixed $offset): bool
            {
                if (is_int($offset)) {
                    return $offset === 0;
                }
                return isset($this->_attrs[(string) $offset]);
            }

            public function offsetGet(mixed $offset): mixed
            {
                if (is_int($offset)) {
                    return $offset === 0 ? $this : null;
                }
                return $this->_attrs[(string) $offset] ?? null;
            }

            public function offsetSet(mixed $offset, mixed $value): void
            {
            }

            public function offsetUnset(mixed $offset): void
            {
            }

            public function __toString(): string
            {
                return $this->_text;
            }
        }
    }

    if (!function_exists('simplexml_load_string')) {
        function simplexml_load_string(string $data): SimpleXMLElement|false
        {
            $root = SimpleXMLElement::parseRoot($data);
            return $root ?? false;
        }
    }
}
