<?php
foreach ( [ 'packages/wordpress', 'scripts' ] as $root ) {
	$files = new RecursiveCallbackFilterIterator(
		new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ),
		static fn( $file ) => 'vendor' !== $file->getFilename() && ! $file->isLink()
	);
	foreach ( new RecursiveIteratorIterator( $files ) as $file ) {
		if ( 'php' === $file->getExtension() ) {
			passthru( escapeshellarg( PHP_BINARY ) . ' -l ' . escapeshellarg( $file->getPathname() ), $code );
			if ( $code ) {
				exit( $code );
			}
		}
	}
}
