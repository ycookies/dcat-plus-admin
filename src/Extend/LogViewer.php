<?php

namespace Dcat\Admin\Extend;


use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

/**
 * Class LogViewer.
 *
 */
class LogViewer
{
    /**
     * The log file name.
     *
     * @var string
     */
    public $file;

    /**
     * @var \Illuminate\Filesystem\Filesystem
     */
    public $files;

    /**
     * @var string
     */
    protected $basePath;

    /**
     * @var string
     */
    protected $currentDirectory;

    /**
     * The path of log file.
     *
     * @var string
     */
    protected $filePath;

    /**
     * Start and end offset in current page.
     *
     * @var array
     */
    protected $pageOffset = [];

    /**
     * @var array
     */
    public static $levelColors = [
        'EMERGENCY' => 'dark',
        'ALERT'     => 'dark',
        'CRITICAL'  => 'danger',
        'ERROR'     => 'danger',
        'WARNING'   => 'warning',
        'NOTICE'    => 'info',
        'INFO'      => 'success',
        'DEBUG'     => 'secondary',
        ''          => 'secondary',
    ];

    /**
     * @var array Bootstrap/Material icon classes per level
     */
    public static $levelIcons = [
        'EMERGENCY' => 'fa-bug',
        'ALERT'     => 'fa-bell',
        'CRITICAL'  => 'fa-fire',
        'ERROR'     => 'fa-times-circle',
        'WARNING'   => 'fa-exclamation-triangle',
        'NOTICE'    => 'fa-info-circle',
        'INFO'      => 'fa-info-circle',
        'DEBUG'     => 'fa-cog',
        ''          => 'fa-file',
    ];

    protected $keyword;

    protected $filename;

    protected $level;

    /**
     * LogViewer constructor.
     *
     * @param null $file
     */
    public function __construct($basePath, $dir, $file = null)
    {
        $this->basePath = $this->getRealPath(rtrim($basePath, '/'));
        $this->currentDirectory = $this->formatPath(rtrim($dir, '/'));
        $this->file = $this->formatPath($file);
        $this->files = new Filesystem();
    }

    protected function getRealPath($path)
    {
        try {
            $paths = explode('/', $path);

            $result = '';
            foreach ($paths as $v) {
                $result .= $v.'/';

                $current = rtrim($result, '/');
                if (is_link($current)) {
                    $result = readlink($current).'/';
                }
            }

            return rtrim($result, '/');
        } catch (\Throwable $e) {
            return $path;
        }
    }

    protected function formatPath($path)
    {
        // 非字符串输入（如数组）一律归一为空串，避免下游字符串拼接报 Array to string conversion
        if (! is_string($path)) {
            return '';
        }

        return $path ? str_replace(['../'], '', $path) : '';
    }

    /**
     * Get file path by giving log file name.
     *
     * @return string
     *
     */
    public function getFilePath()
    {
        if (!$this->filePath) {
            $path = $this->mergeDirectory().'/'.$this->getFile();

            $this->filePath = is_file($path) ? $path : false;
        }

        return $this->filePath;
    }

    public function setKeyword($value)
    {
        $this->keyword = strtolower($value);
    }

    public function setFilename($value)
    {
        $this->filename = $this->formatPath($value);
    }

    public function setLevel($value)
    {
        $this->level = $value ? strtoupper(trim($value)) : '';
    }

    public function getLevel()
    {
        return $this->level;
    }

    /**
     * Get size of log file.
     *
     * @return int
     */
    public function getFilesize()
    {
        if (!$this->getFilePath()) {
            return 0;
        }

        return filesize($this->getFilePath());
    }

    /**
     * Get log file list in storage.
     *
     * @return array
     */
    public function getLogFiles()
    {
        if ($this->filename) {
            return collect($this->files->allFiles($this->mergeDirectory()))->map(function (\SplFileInfo $fileInfo) {
                return $this->replaceBasePath($fileInfo->getRealPath());
            })->filter(function ($v) {
                return Str::contains($v, $this->filename);
            })->toArray();
        }

        $files = glob($this->mergeDirectory().'/*.*');
        //$files = array_combine($files, array_map('filemtime', $files));
        rsort($files);

        return array_map('basename', $files);
    }

    public function getLogDirectories()
    {
        return array_map([$this, 'replaceBasePath'], $this->files->directories($this->mergeDirectory()));
    }

    protected function replaceBasePath($v)
    {
        $basePath = str_replace('\\', '/', $this->getLogBasePath());

        return str_replace($basePath.'/', '', str_replace('\\', '/', $v));
    }

    public function mergeDirectory()
    {
        if (!$this->currentDirectory) {
            return $this->getLogBasePath();
        }

        return $this->getLogBasePath().'/'.$this->currentDirectory;
    }

    /**
     * @return string
     */
    public function getLogBasePath()
    {
        return $this->basePath;
    }

    /**
     * Get the last modified log file.
     *
     * @return string
     */
    public function getLastModifiedLog()
    {
        return current($this->getLogFiles());
    }

    public function getFile()
    {
        if (! $this->file || ! is_string($this->file)) {
            $last = $this->getLastModifiedLog();
            $this->file = is_string($last) ? $last : '';
        }

        return is_string($this->file) ? $this->file : '';
    }

    public function isCurrentFile($file)
    {
        return $this->replaceBasePath($this->getFilePath()) === trim($this->currentDirectory.'/'.$file, '/');
    }

    /**
     * Get previous page url.
     *
     * @return bool|string
     */
    public function getPrevPageUrl()
    {
        if (
            !$this->getFilePath()
            || $this->pageOffset['end'] >= $this->getFilesize() - 1
            || $this->keyword
            || $this->level
        ) {
            return false;
        }


        return admin_route('log-viewer.log-viewer-file', [
            'file' => $this->getFile(),
            'offset' => $this->pageOffset['end'],
            'keyword' => $this->keyword,
            'level' => $this->level,
            'dir' => $this->currentDirectory,
            'filename' => $this->filename,
        ]);
    }

    /**
     * Get Next page url.
     *
     * @return bool|string
     */
    public function getNextPageUrl()
    {
        if (
            !$this->getFilePath()
            || $this->pageOffset['start'] == 0
            || $this->keyword
            || $this->level
        ) {
            return false;
        }

        return admin_route('log-viewer.log-viewer-file', [
            'file' => $this->getFile(),
            'offset' => -$this->pageOffset['start'],
            'keyword' => $this->keyword,
            'level' => $this->level,
            'dir' => $this->currentDirectory,
            'filename' => $this->filename,
        ]);
    }

    /**
     * Get current file modified time.
     *
     * @return int|null
     */
    public function getFileModifiedTime()
    {
        if (!$this->getFilePath()) {
            return null;
        }

        return filemtime($this->getFilePath());
    }

    /**
     * Get current file total lines.
     *
     * @return int
     */
    public function getTotalLines()
    {
        if (!$this->getFilePath()) {
            return 0;
        }

        try {
            return intval(exec('wc -l '.escapeshellarg($this->getFilePath())));
        } catch (\Throwable $e) {
            try {
                return count(file($this->getFilePath()));
            } catch (\Throwable $e2) {
                return 0;
            }
        }
    }

    /**
     * Get log level statistics for current page.
     *
     * @param array $logs
     *
     * @return array
     */
    public function getLevelStats(array $logs)
    {
        $stats = [];

        foreach ($logs as $log) {
            $level = strtoupper($log['level'] ?? '');
            if (!$level) {
                $level = 'NONE';
            }
            if (!isset($stats[$level])) {
                $stats[$level] = 0;
            }
            $stats[$level]++;
        }

        arsort($stats);

        return $stats;
    }

    /**
     * Fetch logs by giving offset.
     *
     * @param int $seek
     * @param int $lines
     * @param int $buffer
     *
     * @return array
     *
     */
    public function fetch($seek = 0, $lines = 20, $buffer = 4096)
    {
        $logs = $this->read($seek, $lines, $buffer);

        if ((!$this->keyword && !$this->level) || !$logs) {
            return $logs;
        }

        $result = [];

        foreach ($logs as $log) {
            $matched = true;

            if ($this->level && strtoupper($log['level'] ?? '') !== $this->level) {
                $matched = false;
            }

            if ($matched && $this->keyword) {
                $matched = Str::contains(strtolower(implode(' ', $log)), $this->keyword);
            }

            if ($matched) {
                $result[] = $log;
            }
        }

        if (count($result) >= $lines || !$this->getNextOffset()) {
            return $result;
        }

        return array_merge($result, $this->fetch($this->getNextOffset(), $lines - count($result), $buffer));
    }

    public function getNextOffset()
    {
        if ($this->pageOffset['start'] == 0) {
            return false;
        }

        return -$this->pageOffset['start'];
    }

    protected function read($seek = 0, $lines = 20, $buffer = 4096)
    {
        if (! $this->getFilePath()) {
            return [];
        }

        $f = fopen($this->getFilePath(), 'rb');

        $type = (preg_match('/\[(\d{4}(?:-\d{2}){2} \d{2}(?::\d{2}){2})\] (\w+)*/', fread($f, 34)) == 0) ? 'txt' : '';

        if ($seek) {
            fseek($f, abs($seek));
        } else {
            fseek($f, 0, SEEK_END);
        }

        if (fread($f, 1) != "\n") {
            $lines -= 1;
        }
        fseek($f, -1, SEEK_CUR);

        // 从前往后读,上一页
        // Start reading
        if ($seek > 0) {
            $output = $this->readPrevPage($f, $lines, $buffer, $type);
            // 从后往前读,下一页
        } else {
            $output = $this->readNextPage($f, $lines, $buffer, $type);
        }

        fclose($f);

        return $this->parseLog($output, $type);
    }

    protected function readPrevPage($f, &$lines, $buffer, $type = '')
    {
        $rule = ($type == 'txt') ? "\n" : "\n[20";
        $output = '';

        $this->pageOffset['start'] = ftell($f);

        while (!feof($f) && $lines >= 0) {
            $output = $output . ($chunk = fread($f, $buffer));
            $lines -= substr_count($chunk, $rule);
        }

        $this->pageOffset['end'] = ftell($f);

        while ($lines++ < 0) {
            $strpos = strrpos($output, $rule) + 1;
            $_ = mb_strlen($output, '8bit') - $strpos;
            $output = substr($output, 0, $strpos);
            $this->pageOffset['end'] -= $_;
        }

        return $output;
    }

    // @lila
    protected function readNextPage($f, &$lines, $buffer, $type = '')
    {
        $rule = ($type == 'txt') ? "\n" : "\n[20";
        $output = '';

        $this->pageOffset['end'] = ftell($f);

        while (ftell($f) > 0 && $lines >= 0) {
            $offset = min(ftell($f), $buffer);
            fseek($f, -$offset, SEEK_CUR);
            $output = ($chunk = fread($f, $offset)) . $output;
            fseek($f, -mb_strlen($chunk, '8bit'), SEEK_CUR);
            $lines -= substr_count($chunk, $rule);
        }

        $this->pageOffset['start'] = ftell($f);

        while ($lines++ < 0) {
            $strpos = strpos($output, $rule) + 1;
            $output = substr($output, $strpos);
            $this->pageOffset['start'] += $strpos;
        }

        return $output;
    }

    /**
     * Get tail logs in log file.
     *
     * @param int $seek
     *
     * @return array
     */
    public function tail($seek)
    {
        // Open the file
        $f = fopen($this->getFilePath(), 'rb');

        if (!$seek) {
            // Jump to last character
            fseek($f, -1, SEEK_END);
        } else {
            fseek($f, abs($seek));
        }

        $output = '';

        while (!feof($f)) {
            $output .= fread($f, 4096);
        }

        $pos = ftell($f);

        fclose($f);

        $logs = [];

        foreach ($this->parseLog(trim($output)) as $log) {
            $logs[] = $this->renderTableRow($log);
        }

        return [$pos, $logs];
    }

    /**
     * Render table row.
     *
     * @param $log
     *
     * @return string
     */
    protected function renderTableRow($log)
    {
        $color = self::$levelColors[$log['level']] ?? 'black';

        $index = uniqid();

        $button = '';

        if (!empty($log['trace'])) {
            $button = "<a class=\"btn btn-primary btn-xs\" data-toggle=\"collapse\" data-target=\".trace-{$index}\"><i class=\"fa fa-info\"></i>&nbsp;&nbsp;Exception</a>";
        }

        $trace = '';

        if (!empty($log['trace'])) {
            $trace = "<tr class=\"collapse trace-{$index}\">
    <td colspan=\"5\"><div style=\"white-space: pre-wrap;background: #333;color: #fff; padding: 10px;\">{$log['trace']}</div></td>
</tr>";
        }

        return <<<TPL
<tr style="background-color: rgb(255, 255, 213);">
    <td><span class="label bg-{$color}">{$log['level']}</span></td>
    <td><strong>{$log['env']}</strong></td>
    <td  style="width:150px;">{$log['time']}</td>
    <td><code>{$log['info']}</code></td>
    <td>$button</td>
</tr>
$trace
TPL;
    }

    /**
     * Parse raw log text to array.
     *
     * @param $raw
     *
     * @return array
     */
    protected function parseLog($raw, $type = '')
    {
        if ($type == 'txt') {
            $logs = preg_split('/(\r\n|\n)/', trim($raw), -1, PREG_SPLIT_NO_EMPTY);
            if ($logs === false) {
                // PCRE 限制兜底：explode 逐行（不会失败）
                $logs = array_filter(explode("\n", trim($raw)), 'strlen');
            }
        } else {
            $logs = preg_split('/\[(\d{4}(?:-\d{2}){2} \d{2}(?::\d{2}){2})\] (\w+)\.(\w+):((?:(?!{"exception").)*)?/', trim($raw), -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);

            if ($logs === false) {
                // 大日志文件/超长异常堆栈会触发 PCRE 回溯或 JIT 栈限制，preg_split 返回 false，
                // 原 foreach(false) 直接 500——退化为逐行解析，产出与主路径一致的记录结构
                return $this->parseLogLineByLine(trim($raw));
            }

            foreach ($logs as $index => $log) {
                if (preg_match('/^\d{4}/', $log)) {
                    break;
                } else {
                    unset($logs[$index]);
                }
            }
        }

        if (empty($logs)) {
            return [];
        }

        $parsed = [];
        $logs = array_values($logs);

        if ($type == 'txt') {
            foreach ($logs as $log) {
                $parsed[] = [
                    'time' => '',
                    'env' => '',
                    'level' => '',
                    'info' => $log,
                    'trace' => '',
                ];
            }
            $parsed = array_reverse($parsed);
        } else {
            foreach (array_chunk($logs, 5) as $log) {
                $parsed[] = [
                    'time' => $log[0] ?? '',
                    'env' => $log[1] ?? '',
                    'level' => $log[2] ?? '',
                    'info' => $log[3] ?? '',
                    'trace' => $this->replaceRootPath(trim($log[4] ?? '')),
                ];
            }
            rsort($parsed);
        }

        unset($logs);

        return $parsed;
    }

    /**
     * 逐行兜底解析（整段 preg_split 受 PCRE 限制失败时）：
     * 日志头行开新条目，其余行并入堆栈，产出与主路径一致的 time/env/level/info/trace 结构。
     */
    protected function parseLogLineByLine($raw)
    {
        $parsed = [];
        $current = null;
        $lines = preg_split('/\r\n|\n/', $raw);
        if ($lines === false) {
            $lines = explode("\n", $raw);
        }

        foreach ($lines as $line) {
            if (preg_match('/^\[(\d{4}(?:-\d{2}){2} \d{2}(?::\d{2}){2})\] (\w+)\.(\w+):(.*)$/', $line, $m)) {
                if ($current !== null) {
                    $parsed[] = $current;
                }
                $current = [
                    'time' => $m[1],
                    'env' => $m[2],
                    'level' => $m[3],
                    'info' => trim($m[4]),
                    'trace' => '',
                ];
            } elseif ($current !== null && $line !== '') {
                $current['trace'] .= ($current['trace'] === '' ? '' : "\n").$line;
            }
        }
        if ($current !== null) {
            $parsed[] = $current;
        }

        foreach ($parsed as &$p) {
            $p['trace'] = $this->replaceRootPath(trim($p['trace']));
        }
        unset($p);

        rsort($parsed);

        return $parsed;
    }

    protected function replaceRootPath($content)
    {
        $basePath = str_replace('\\', '/', base_path() . '/');

        return str_replace($basePath, '', str_replace(['\\\\', '\\'], '/', $content));
    }
}