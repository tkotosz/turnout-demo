<?php

declare(strict_types=1);

namespace Turnout\Demo\Presentation\Cli\ImportUsers;

use CuyZ\Valinor\Mapper\MappingError;
use CuyZ\Valinor\MapperBuilder;
use Turnout\Demo\Application\ImportUsers\Data\Import;
use Turnout\Mapping\Problems;

/**
 * The file named read into the use case's command: JSON as the endpoint's body is,
 * `{"rows": [{"name": …, "email": …}, …]}` (a field not given is empty; the use case checks them).
 * What the request's body is to the endpoint, the file is to the command.
 */
final readonly class ReadFile
{
    public function __invoke(ImportUsersInput $input): Import|UnreadableFile
    {
        $text = is_file($input->file) ? file_get_contents($input->file) : false;
        if ($text === false) {
            return new UnreadableFile(["no file $input->file"]);
        }
        try {
            $data = json_decode($text, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            return new UnreadableFile(['the file is not JSON: ' . $e->getMessage()]);
        }
        try {
            return new MapperBuilder()->mapper()->map(Import::class, $data);
        } catch (MappingError $error) {
            $problems = [];
            foreach (Problems::of($error) as $where => $problem) {
                $problems[] = "$where: $problem";
            }

            return new UnreadableFile($problems);
        }
    }
}
