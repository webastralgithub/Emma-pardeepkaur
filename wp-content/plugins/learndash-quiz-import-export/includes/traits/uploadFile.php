<?php
if ( ! defined( 'ABSPATH' ) ) exit;

trait UploadFile{

    public function get_dir_path($user_id = null){
         $upload_dir   = wp_upload_dir();

        return $upload_dir['basedir'] . '/ld_aq_uploads/' . ($user_id ? $user_id : get_current_user_id());

    }
    public function uploadDocxFiles(
            $key1 = 'wn_ld_quiz_question_docx_file',
            $key2 = 'wn_ld_quiz_answer_docx_file'
        ) {

            // $current_user = wp_get_current_user();
            $user_dirname = $this->get_dir_path();
            if (! file_exists($user_dirname)) {
                wp_mkdir_p($user_dirname);
            }

            // var_dump($_FILES);
            if (empty($_FILES[$key1]['tmp_name'])  || empty($_FILES[$key2]['tmp_name'])) {
                wp_send_json_error(['message' => __('Please upload both question and answer docx files.', 'wn-ld-quiz-import-export'), 'status' => false]);
            }

            $formats = [
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
                'application/msword' => 'docx',
                'application/octet-stream' => 'docx'
            ];

            // var_dump($_FILES);
            //             error_log(print_r($_FILES, true));

            $result = $this->uploadFile(
                $user_dirname,
                $_FILES[$key1]['name'],
                $_FILES[$key1]['tmp_name'],
                $formats
            );
            if (is_array($result)) {
                wp_send_json_error($result);
            }
            $result2 = $this->uploadFile(
                $user_dirname,
                $_FILES[$key2]['name'],
                $_FILES[$key2]['tmp_name'],
                $formats
            );
            if (is_array($result2)) {
                wp_send_json_error($result2);
            }

            $this->file_uploaded = [
                'question_file' => $result,
                'answer_file' => $result2,
            ];


            set_transient(
                $this->file_path_transient_key,
                $this->file_uploaded,
                HOUR_IN_SECONDS
            );

            update_option(
                $this->file_path_transient_key,
                $this->file_uploaded
            );

            return $this->file_uploaded;
        }

        static function fileExists($filePath)
        {
            return is_file($filePath) && file_exists($filePath);
        }
        public function uploadFile(string $path, string $file, string $tmp_path, $type = [])
        {
            $format_validation = $this->is_file_format_accepted($tmp_path, $type);

            if (!$format_validation['status']) {
                return $format_validation;
            }

            $path = trailingslashit($path);

            $filename = (string) mt_rand(11111111, 999999999);
            $filename .= time();
            $filename .= '.' . pathinfo($file, PATHINFO_EXTENSION);

            if (self::fileExists($path . $filename)) {
                $filename = mt_rand(11111111, 99999999) . $filename;
                return $this->recursiveUpload($tmp_path, $path, $filename, 0);
            } else if (file_exists($tmp_path)) {
                if (move_uploaded_file($tmp_path, $path . $filename)) {
                    return $path . $filename;
                }
                return ['message' => __('Error moving file at specified directory', 'wn-ld-quiz-import-export'), 'status' => false];
            }
            return ['message' => __('File could not be uploaded successfully', 'wn-ld-quiz-import-export'),  'status' => false];
        }

        public function recursiveUpload($tmp_path, $path, $filename, $size, $maxAttempts = 20)
        {
            // try {
            if (self::fileExists($path . $filename)) {
                if ($maxAttempts <= 0) {
                    return ['message' => __('We can\'t be able to rename your file.', 'wn-ld-quiz-import-export'), 'status' => false];
                    // throw new FileRenamingError(str_replace('{file}', $filename, Image::RENAME_ERROR));
                }
                $filename = mt_rand(111111111, 999999999) . $filename;
                return $this->recursiveUpload($tmp_path, $path, $filename, $size, $maxAttempts - 1);
            } else {
                if (move_uploaded_file($tmp_path, $path . $filename)) {
                    return $path . $filename;
                }
                return ['message' => __('We can\'t be able to move your file.', 'wn-ld-quiz-import-export'), 'status' => false];
            }
            // } catch (\InvalidArgumentException $e) {
            //     Application::app()->error->handleException($e);
            // }
        }

        /**
         * A smart hacker can easily change file extension 
         * with reverse unicode characters which will make look
         * like a normal extension but from inner it would
         * be a .exe malware
         * so ditch extension check and verify
         * the file signature to make sure
         * that the uploaded file is
         * what we expect.
         * @param mixed $tmpPath
         * @param mixed $types
         * @return array{format: mixed, mime: bool|string, status: bool|array{message: string, status: bool}|array{msg: string, status: bool}}
         */
        function is_file_format_accepted($tmpPath, $types = []): array
        {
            // Check file signature
            $fileSignature = file_get_contents($tmpPath, false, null, 0, 12);
            if ($fileSignature === false) {
                return ['message' => __('Your file couldn\'t be uploaded ', 'wn-ld-quiz-import-export'), 'status' => false];
            }
            // Verify if the file signature corresponds to an image format
            $finfo = new \finfo(FILEINFO_MIME_TYPE);

            $mime = $finfo->buffer($fileSignature);
            if (empty($types[$mime])) {
                return ['message' => __('The given format of file is not accepted. '.$mime, 'wn-ld-quiz-import-export'), 'status' => false];
            }
            return ['mime' => $mime, 'format' => $types[$mime], 'status' => true];
        }
}