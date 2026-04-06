/**
 * API通信フック
 *
 * @package
 */

import { useState, useCallback } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';

/**
 * useApi フック
 *
 * @return {Object} API通信用のメソッドと状態
 */
export const useApi = () => {
	const [ loading, setLoading ] = useState( false );
	const [ error, setError ] = useState( null );

	/**
	 * APIリクエストを実行
	 *
	 * @param {string} path    APIパス
	 * @param {Object} options オプション
	 * @return {Promise<Object>} レスポンスデータ
	 */
	const request = useCallback( async ( path, options = {} ) => {
		setLoading( true );
		setError( null );

		try {
			const response = await apiFetch( {
				path: `/gdto/v1${ path }`,
				...options,
			} );

			return response;
		} catch ( err ) {
			const errorMessage = err.message || 'リクエストに失敗しました';
			setError( errorMessage );
			throw err;
		} finally {
			setLoading( false );
		}
	}, [] );

	/**
	 * GETリクエスト
	 *
	 * @param {string} path APIパス
	 * @return {Promise<Object>} レスポンスデータ
	 */
	const get = useCallback(
		( path ) => request( path, { method: 'GET' } ),
		[ request ]
	);

	/**
	 * POSTリクエスト
	 *
	 * @param {string} path APIパス
	 * @param {Object} data リクエストデータ
	 * @return {Promise<Object>} レスポンスデータ
	 */
	const post = useCallback(
		( path, data = {} ) =>
			request( path, {
				method: 'POST',
				data,
			} ),
		[ request ]
	);

	/**
	 * エラーをクリア
	 */
	const clearError = useCallback( () => {
		setError( null );
	}, [] );

	return {
		loading,
		error,
		request,
		get,
		post,
		clearError,
	};
};

export default useApi;
