<?php

namespace App\Service;

use App\Entity\Contact;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

final readonly class ContactExporter
{
    private const array HEADERS = ['Prénom', 'Nom', 'Téléphone', 'E-mail', 'Ville', 'Événement', "Date d'inscription (accord marketing)"];

    /** @param iterable<Contact> $contacts */
    public function export(iterable $contacts, string $path): void
    {
        $timezone = new \DateTimeZone('Africa/Tunis');
        $writer = new Writer();
        $writer->openToFile($path);
        $writer->addRow($this->row(self::HEADERS, new Style(fontBold: true)));

        foreach ($contacts as $contact) {
            $writer->addRow($this->row([
                (string) $contact->getFirstName(),
                (string) $contact->getLastName(),
                (string) $contact->getPhone(),
                (string) $contact->getEmail(),
                (string) $contact->getCity(),
                (string) $contact->getEvent(),
                $contact->getCreatedAt()->setTimezone($timezone)->format('d/m/Y H:i'),
            ], new Style()));
        }

        $writer->close();
    }

    /**
     * Visitors type these values: forcing text cells keeps phone numbers intact and
     * prevents an entry starting with "=" from running as a formula in Excel.
     *
     * @param list<string> $values
     */
    private function row(array $values, Style $style): Row
    {
        return new Row(array_map(static fn (string $value) => new StringCell($value, $style), $values));
    }
}
