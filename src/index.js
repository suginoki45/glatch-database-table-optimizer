/**
 * WordPress Glatch Database Table Optimizer
 *
 * @package
 */

import { createRoot } from '@wordpress/element';
import App from './App';
import './styles/main.scss';

// Reactアプリをマウント
const container = document.getElementById( 'gdto-app' );
if ( container ) {
	const root = createRoot( container );
	root.render( <App /> );
}
