import 'dart:convert';
import 'dart:io';
import 'dart:typed_data';

import 'package:crypto/crypto.dart';
import 'package:dio/dio.dart';
import 'package:path_provider/path_provider.dart';

import 'network_identity.dart';

const _maxPhoto = 12 * 1024 * 1024;
const _maxCache = 250 * 1024 * 1024;
final _dio = Dio(BaseOptions(
  connectTimeout: const Duration(seconds: 10),
  receiveTimeout: const Duration(seconds: 20),
  headers: nativeRequestHeaders,
));
bool _allowed(Uri url) =>
    url.scheme == 'https' &&
    const {'ghumnajaun.com', 'www.ghumnajaun.com'}.contains(url.host);
Future<Directory> _directory() async => Directory(
    '${(await getApplicationSupportDirectory()).path}/offline_photos');
String _name(Uri url) => sha256.convert(utf8.encode(url.toString())).toString();

Future<Uint8List?> readOfflinePhoto(Uri url) async {
  if (!_allowed(url)) return null;
  try {
    final file = File('${(await _directory()).path}/${_name(url)}');
    return await file.exists() ? await file.readAsBytes() : null;
  } catch (_) {
    return null;
  }
}

Future<bool> cacheOfflinePhoto(Uri url) async {
  if (!_allowed(url)) return false;
  try {
    final directory = await _directory();
    await directory.create(recursive: true);
    final file = File('${directory.path}/${_name(url)}');
    if (await file.exists()) return true;
    var size = 0;
    await for (final entry in directory.list()) {
      if (entry is File) size += await entry.length();
    }
    if (size >= _maxCache) return false;
    final token = CancelToken();
    final response = await _dio.get<List<int>>(url.toString(),
        options:
            Options(responseType: ResponseType.bytes, followRedirects: false),
        cancelToken: token, onReceiveProgress: (received, total) {
      if (received > _maxPhoto ||
          total > _maxPhoto ||
          received + size > _maxCache) {
        token.cancel('Image storage limit');
      }
    });
    final bytes = response.data;
    if (bytes == null ||
        bytes.isEmpty ||
        bytes.length > _maxPhoto ||
        bytes.length + size > _maxCache ||
        !(response.headers.value('content-type') ?? '').startsWith('image/'))
      return false;
    final pending = File('${file.path}.tmp');
    await pending.writeAsBytes(bytes, flush: true);
    await pending.rename(file.path);
    return true;
  } catch (_) {
    return false;
  }
}
