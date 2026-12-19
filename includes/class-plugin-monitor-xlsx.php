<?php
/**
 * A small Excel file: one sheet, its first row bold, always in sight and with
 * filters. Every cell is text. A CSV would not do: Excel makes a date of a
 * version like 1.1.3 and a formula of a text that begins with "=".
 *
 * @package Plugin_Monitor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin_Monitor_Xlsx {

	const XML  = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
	const MAIN = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
	const RELS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
	const PACK = 'http://schemas.openxmlformats.org/package/2006';
	const TYPE = 'application/vnd.openxmlformats-officedocument.spreadsheetml.';

	/** The widest a column gets, in characters. */
	const MAX_WIDTH = 60;

	/**
	 * @param array[] $rows The headings, then the rows: texts, as many in each.
	 * @return string The file.
	 */
	public static function make( $rows ) {
		// WordPress's own: PHP's ZipArchive is not on every server.
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/class-pclzip.php';
		$parts = array();
		foreach ( self::parts( $rows ) as $name => $content ) {
			$parts[] = array(
				PCLZIP_ATT_FILE_NAME    => $name,
				PCLZIP_ATT_FILE_CONTENT => self::XML . $content,
			);
		}
		$path = wp_tempnam( 'plugin-monitor-report' );
		$zip  = new PclZip( $path );
		$done = $zip->create( $parts );
		$file = $done ? (string) file_get_contents( $path ) : '';
		wp_delete_file( $path );
		if ( '' === $file ) {
			wp_die( esc_html( $zip->errorInfo( true ) ) );
		}
		return $file;
	}

	/**
	 * @param array[] $rows Rows.
	 * @return string[] Name in the file => XML.
	 */
	private static function parts( $rows ) {
		return array(
			'[Content_Types].xml'        => '<Types xmlns="' . self::PACK . '/content-types">'
				. '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
				. '<Default Extension="xml" ContentType="application/xml"/>'
				. '<Override PartName="/xl/workbook.xml" ContentType="' . self::TYPE . 'sheet.main+xml"/>'
				. '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="' . self::TYPE . 'worksheet+xml"/>'
				. '<Override PartName="/xl/styles.xml" ContentType="' . self::TYPE . 'styles+xml"/></Types>',
			'_rels/.rels'                => self::relations( array( 'officeDocument' => 'xl/workbook.xml' ) ),
			'xl/workbook.xml'            => '<workbook xmlns="' . self::MAIN . '" xmlns:r="' . self::RELS . '"><sheets><sheet name="Plugin Monitor" sheetId="1" r:id="rId1"/></sheets></workbook>',
			'xl/_rels/workbook.xml.rels' => self::relations( array( 'worksheet' => 'worksheets/sheet1.xml', 'styles' => 'styles.xml' ) ),
			'xl/styles.xml'              => '<styleSheet xmlns="' . self::MAIN . '">'
				. '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
				. '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
				. '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
				. '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
				// 49 is "Text": it stays so when one edits the cell.
				. '<cellXfs count="2"><xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/><xf numFmtId="49" fontId="1" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1"/></cellXfs></styleSheet>',
			'xl/worksheets/sheet1.xml'   => self::sheet( $rows ),
		);
	}

	/**
	 * @param string[] $targets Kind => part, numbered rId1, rId2…
	 * @return string
	 */
	private static function relations( $targets ) {
		$xml = '';
		foreach ( array_keys( $targets ) as $i => $kind ) {
			$xml .= '<Relationship Id="rId' . ( $i + 1 ) . '" Type="' . self::RELS . '/' . $kind . '" Target="' . $targets[ $kind ] . '"/>';
		}
		return '<Relationships xmlns="' . self::PACK . '/relationships">' . $xml . '</Relationships>';
	}

	/**
	 * @param array[] $rows Rows.
	 * @return string
	 */
	private static function sheet( $rows ) {
		$widths = array_fill( 0, count( $rows[0] ), 0 );
		$data   = '';
		foreach ( $rows as $i => $row ) {
			$data .= '<row r="' . ( $i + 1 ) . '">';
			foreach ( array_values( $row ) as $column => $text ) {
				$widths[ $column ] = max( $widths[ $column ], mb_strlen( (string) $text ) );
				$data             .= '<c r="' . chr( 65 + $column ) . ( $i + 1 ) . '" s="' . ( $i ? 0 : 1 ) . '" t="inlineStr"><is><t xml:space="preserve">' . self::text( $text ) . '</t></is></c>';
			}
			$data .= '</row>';
		}
		$columns = '';
		foreach ( $widths as $column => $width ) {
			// Room for the filter's arrow next to a heading.
			$columns .= sprintf( '<col min="%1$d" max="%1$d" width="%2$d" customWidth="1"/>', $column + 1, min( self::MAX_WIDTH, $width + 4 ) );
		}
		return '<worksheet xmlns="' . self::MAIN . '"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
			. '<cols>' . $columns . '</cols><sheetData>' . $data . '</sheetData>'
			. '<autoFilter ref="A1:' . chr( 64 + count( $widths ) ) . count( $rows ) . '"/></worksheet>';
	}

	/**
	 * @param string $text Any text: sites send it.
	 * @return string Safe in XML, without characters it does not allow.
	 */
	private static function text( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE | ENT_DISALLOWED, 'UTF-8' );
	}
}
