<?php
/** Generate synthetic inputs outside the timed section. Run from PHP CLI only. */
if ( 'cli' !== PHP_SAPI ) {
	exit;
}
require __DIR__ . '/bootstrap.php';

use Debugora\{Log_Reader, Error_Grouper, Privacy};

$base = sys_get_temp_dir() . '/debugora-bench-' . bin2hex( random_bytes( 8 ) );
mkdir( $base, 0700 );
$file = $base . '/debug.log';
$unit = 1024 * 1024;
$line = str_pad( 'Warning: repeated', 63, '.' ) . "\n";
$median = static function ( array $values ) {
	sort( $values );
	return $values[2];
};
echo PHP_OS_FAMILY, ' ', PHP_VERSION, "\n";
echo "Case | input | bytes | lines | entries | groups | shown | limited | hidden | ms | mask ms | peak MiB\n";
try {
	foreach ( [ 'empty', 'small', '2 MiB', '10 MiB', '100 MiB', 'one line', 'repeat', 'unique', 'privacy' ] as $case ) {
		$handle = fopen( $file, 'wb' );
		if ( str_ends_with( $case, 'MiB' ) || 'one line' === $case ) {
			$chunk = 'one line' === $case ? str_repeat( 'x', $unit ) : str_repeat( $line, $unit / 64 );
			$size = 'one line' === $case ? 10 : (int) $case;
			for ( $i = 0; $i < $size; ++$i ) {
				fwrite( $handle, $chunk );
			}
			unset( $chunk );
		} elseif ( 'small' === $case ) {
			fwrite( $handle, file_get_contents( __DIR__ . '/fixtures/sample.txt' ) );
		} elseif ( 'empty' !== $case ) {
			for ( $i = 0; $i < 4000; ++$i ) {
				fwrite( $handle, match ( $case ) {
					'repeat' => $line,
					'unique' => "Notice: unique $i\n",
					'privacy' => "Warning: $i text@example.invalid 192.0.2.2 password=synthetic\n",
				} );
			}
		}
		fclose( $handle );
		$run = $mask = $peak = [];
		for ( $i = 0; $i < 6; ++$i ) {
			unset( $log, $sample, $shown );
			memory_reset_peak_usage();
			$start = hrtime( true );
			$log = Log_Reader::read( $base, true );
			$sample = Error_Grouper::analyze( $log );
			$mid = hrtime( true );
			$shown = array_map( Privacy::message( ... ), $sample['groups'] );
			$end = hrtime( true );
			if ( $i ) {
				$run[] = ( $mid - $start ) / 1e6;
				$mask[] = ( $end - $mid ) / 1e6;
				$peak[] = memory_get_peak_usage() / $unit;
			}
		}
		printf( "%s | %d | %d | %d | %d | %d | %d | %d | %d | %.3f | %.3f | %.2f\n",
			$case, $log['size'], $sample['bytes'], $sample['lines'], array_sum( $sample['counts'] ),
			count( $sample['groups'] ), count( $shown ), $sample['limited'], $sample['hidden'],
			$median( $run ), $median( $mask ), max( $peak )
		);
	}
} finally {
	unlink( $file );
	rmdir( $base );
}
