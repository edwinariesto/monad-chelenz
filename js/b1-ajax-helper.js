/**
 * ============================================================
 * FILE: js/b1-ajax-helper.js
 * AJAX Helper with Bilingual SweetAlert2 Support for CHELENZ
 * ============================================================
 */

// ============================================================
// TRANSLATIONS
// ============================================================
var i18n = {
    id: {
        processing: 'Memproses...',
        error: 'Terjadi Kesalahan',
        serverError: 'Tidak dapat terhubung ke server',
        ok: 'OK',

        // Video actions
        saveVideo: 'Simpan Video',
        videoSaved: 'Video berhasil disimpan',
        videoFailed: 'Video gagal disimpan',
        emptyFields: 'Semua field wajib diisi',
        titleTooShort: 'Judul minimal 3 karakter',
        invalidUrl: 'URL tidak valid',

        // Status actions
        changeStatus: 'Ubah Status?',
        statusChanged: 'Status berhasil diubah',
        statusFailed: 'Status gagal diubah',
        statusDraft: 'Draft',
        statusPublished: 'Published',
        statusArchived: 'Diarsipkan',
        statusRejected: 'Ditolak',

        // Delete actions
        deleteVideo: 'Hapus Video?',
        deleteWarning: 'Video yang dihapus tidak bisa dikembalikan!',
        videoDeleted: 'Video berhasil dihapus',
        deleteFailed: 'Video gagal dihapus',
        cannotDelete: 'Video sedang dalam proses review',

        // Access denied
        accessDenied: 'Akses Ditolak',
        noAccessVideo: 'Anda tidak memiliki hak untuk video ini',

        // Submission actions
        approveTitle: 'Approve Submission?',
        approveWarning: 'Video akan disetujui dan reward akan ditransfer. Tindakan ini tidak bisa dibatalkan!',
        approveBtn: 'Ya, approve!',
        submissionApproved: 'Submission berhasil diapprove',
        approveFailed: 'Submission gagal diapprove',
        onlyChallenger: 'Hanya challenger yang bisa approve',

        rejectTitle: 'Tolak Submission',
        rejectPlaceholder: 'Masukkan alasan penolakan...',
        rejectWarning: 'Video tidak sesuai kriteria...',
        rejectBtn: 'Tolak',
        submissionRejected: 'Submission berhasil ditolak',
        rejectFailed: 'Submission gagal ditolak',
        reasonTooShort: 'Alasan minimal 10 karakter!'
    },
    en: {
        processing: 'Processing...',
        error: 'Error Occurred',
        serverError: 'Cannot connect to server',
        ok: 'OK',

        // Video actions
        saveVideo: 'Save Video',
        videoSaved: 'Video saved successfully',
        videoFailed: 'Failed to save video',
        emptyFields: 'All fields are required',
        titleTooShort: 'Title must be at least 3 characters',
        invalidUrl: 'Invalid URL',

        // Status actions
        changeStatus: 'Change Status?',
        statusChanged: 'Status changed successfully',
        statusFailed: 'Failed to change status',
        statusDraft: 'Draft',
        statusPublished: 'Published',
        statusArchived: 'Archived',
        statusRejected: 'Rejected',

        // Delete actions
        deleteVideo: 'Delete Video?',
        deleteWarning: 'Deleted videos cannot be recovered!',
        videoDeleted: 'Video deleted successfully',
        deleteFailed: 'Failed to delete video',
        cannotDelete: 'Video is under review process',

        // Access denied
        accessDenied: 'Access Denied',
        noAccessVideo: 'You do not have permission for this video',

        // Submission actions
        approveTitle: 'Approve Submission?',
        approveWarning: 'Video will be approved and reward will be transferred. This action cannot be undone!',
        approveBtn: 'Yes, approve!',
        submissionApproved: 'Submission approved successfully',
        approveFailed: 'Failed to approve submission',
        onlyChallenger: 'Only challenger can approve',

        rejectTitle: 'Reject Submission',
        rejectPlaceholder: 'Enter rejection reason...',
        rejectWarning: 'Video does not meet criteria...',
        rejectBtn: 'Reject',
        submissionRejected: 'Submission rejected successfully',
        rejectFailed: 'Failed to reject submission',
        reasonTooShort: 'Reason must be at least 10 characters!'
    }
};

// Get current language (check localStorage first, then default to ID)
function getLang() {
    return localStorage.getItem('chelnz_lang') || 'id';
}

// Translation helper
function t(key) {
    const lang = getLang();
    return i18n[lang][key] || i18n['id'][key] || key;
}

// ============================================================
// MAIN OBJECT: ChelenzAjax
// ============================================================
var ChelenzAjax = {

    config: {
        baseUrl: '',
        showLoading: true
    },

    // Generic AJAX request
    ajax: function(options) {
        var defaults = {
            url: '',
            type: 'POST',
            data: {},
            dataType: 'text',
            beforeSend: function() {},
            success: function(response) {},
            error: function(xhr, status, error) {}
        };

        var settings = $.extend({}, defaults, options);

        $.ajax({
            url: settings.url,
            type: settings.type,
            data: settings.data,
            dataType: settings.dataType,
            beforeSend: function(xhr) {
                if (settings.showLoading !== false) {
                    Swal.fire({
                        title: t('processing'),
                        allowOutsideClick: false,
                        didOpen: function() {
                            Swal.showLoading();
                        }
                    });
                }
                settings.beforeSend(xhr);
            },
            success: function(response) {
                Swal.close();
                settings.success(response);
            },
            error: function(xhr, status, error) {
                Swal.close();
                Swal.fire({
                    icon: 'error',
                    title: t('error'),
                    text: t('serverError'),
                    confirmButtonColor: '#667EEA'
                });
                settings.error(xhr, status, error);
            }
        });
    },

    // Save video (add/edit)
    simpanVideo: function(formData, callback) {
        this.ajax({
            url: 'api/c4-video-simpan.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'text',
            success: function(response) {
                var r = $.trim(response);

                if (r === "success") {
                    Swal.fire({
                        icon: 'success',
                        title: t('videoSaved'),
                        confirmButtonColor: '#667EEA'
                    }).then(function() {
                        if (callback) callback(true);
                    });
                } else if (r === "getDataKosong") {
                    Swal.fire({
                        icon: 'error',
                        title: t('saveVideo'),
                        text: t('emptyFields'),
                        confirmButtonColor: '#667EEA'
                    });
                } else if (r === "getJudulPendek") {
                    Swal.fire({
                        icon: 'error',
                        title: t('saveVideo'),
                        text: t('titleTooShort'),
                        confirmButtonColor: '#667EEA'
                    });
                } else if (r === "getUrlTidakValid") {
                    Swal.fire({
                        icon: 'error',
                        title: t('saveVideo'),
                        text: t('invalidUrl'),
                        confirmButtonColor: '#667EEA'
                    });
                } else if (r === "getTidakPunyaAkses") {
                    Swal.fire({
                        icon: 'error',
                        title: t('accessDenied'),
                        text: t('noAccessVideo'),
                        confirmButtonColor: '#667EEA'
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: t('videoFailed'),
                        confirmButtonColor: '#667EEA'
                    });
                }
            }
        });
    },

    // Change video status
    ubahStatusVideo: function(kodeVideo, statusBaru, walletUser, callback) {
        var statusLabels = {
            'published': t('statusPublished'),
            'draft': t('statusDraft'),
            'archived': t('statusArchived'),
            'rejected': t('statusRejected')
        };

        Swal.fire({
            title: t('changeStatus'),
            text: statusLabels[statusBaru] || statusBaru,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#007AFF',
            cancelButtonColor: '#6c757d',
            confirmButtonText: getLang() === 'id' ? 'Ya, lanjutkan!' : 'Yes, continue!',
            cancelButtonText: getLang() === 'id' ? 'Batal' : 'Cancel'
        }).then(function(result) {
            if (result.isConfirmed) {
                var data = {
                    kode_video: kodeVideo,
                    status_baru: statusBaru,
                    wallet_user: walletUser
                };

                ChelenzAjax.ajax({
                    url: 'api/c1-video-status.php',
                    type: 'POST',
                    data: data,
                    dataType: 'text',
                    success: function(response) {
                        var r = $.trim(response);

                        if (r === "success") {
                            Swal.fire({
                                icon: 'success',
                                title: t('statusChanged'),
                                confirmButtonColor: '#667EEA'
                            }).then(function() {
                                if (callback) callback(true);
                            });
                        } else if (r === "getTidakPunyaAkses") {
                            Swal.fire({
                                icon: 'error',
                                title: t('accessDenied'),
                                text: t('noAccessVideo'),
                                confirmButtonColor: '#667EEA'
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: t('statusFailed'),
                                confirmButtonColor: '#667EEA'
                            });
                        }
                    }
                });
            }
        });
    },

    // Delete video
    hapusVideo: function(kodeVideo, walletUser, callback) {
        Swal.fire({
            title: t('deleteVideo'),
            text: t('deleteWarning'),
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#FF3B30',
            cancelButtonColor: '#6c757d',
            confirmButtonText: getLang() === 'id' ? 'Ya, hapus!' : 'Yes, delete!',
            cancelButtonText: getLang() === 'id' ? 'Batal' : 'Cancel'
        }).then(function(result) {
            if (result.isConfirmed) {
                var data = {
                    kode_video: kodeVideo,
                    wallet_user: walletUser
                };

                ChelenzAjax.ajax({
                    url: 'api/c2-video-hapus.php',
                    type: 'POST',
                    data: data,
                    dataType: 'text',
                    success: function(response) {
                        var r = $.trim(response);

                        if (r === "success") {
                            Swal.fire({
                                icon: 'success',
                                title: t('videoDeleted'),
                                confirmButtonColor: '#667EEA'
                            }).then(function() {
                                if (callback) callback(true);
                            });
                        } else if (r === "getTidakPunyaAkses") {
                            Swal.fire({
                                icon: 'error',
                                title: t('accessDenied'),
                                text: t('noAccessVideo'),
                                confirmButtonColor: '#667EEA'
                            });
                        } else if (r === "getVideoSedangDiproses") {
                            Swal.fire({
                                icon: 'error',
                                title: getLang() === 'id' ? 'Tidak Bisa Dihapus' : 'Cannot Delete',
                                text: t('cannotDelete'),
                                confirmButtonColor: '#667EEA'
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: t('deleteFailed'),
                                confirmButtonColor: '#667EEA'
                            });
                        }
                    }
                });
            }
        });
    },

    // Tolak video
    tolakVideo: function(kodeVideo, walletChallenger, callback) {
        Swal.fire({
            title: getLang() === 'id' ? 'Tolak Video' : 'Reject Video',
            text: getLang() === 'id' ? 'Masukkan alasan penolakan:' : 'Enter rejection reason:',
            input: 'textarea',
            inputPlaceholder: t('rejectPlaceholder'),
            inputAttributes: {
                'aria-label': 'Rejection reason'
            },
            showCancelButton: true,
            confirmButtonText: t('rejectBtn'),
            cancelButtonText: getLang() === 'id' ? 'Batal' : 'Cancel',
            confirmButtonColor: '#FF3B30',
            cancelButtonColor: '#6c757d',
            inputValidator: function(value) {
                if (!value || value.length < 10) {
                    return t('reasonTooShort');
                }
            }
        }).then(function(result) {
            if (result.isConfirmed) {
                var data = {
                    kode_video: kodeVideo,
                    alasan_tolak: result.value,
                    wallet_challenger: walletChallenger
                };

                ChelenzAjax.ajax({
                    url: 'api/c3-video-tolak.php',
                    type: 'POST',
                    data: data,
                    dataType: 'text',
                    success: function(response) {
                        var r = $.trim(response);

                        if (r === "success") {
                            Swal.fire({
                                icon: 'warning',
                                title: getLang() === 'id' ? 'Ditolak' : 'Rejected',
                                text: getLang() === 'id' ? 'Video berhasil ditolak' : 'Video rejected successfully',
                                confirmButtonColor: '#667EEA'
                            }).then(function() {
                                if (callback) callback(true);
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: getLang() === 'id' ? 'Gagal' : 'Failed',
                                text: getLang() === 'id' ? 'Video gagal ditolak' : 'Failed to reject video',
                                confirmButtonColor: '#667EEA'
                            });
                        }
                    }
                });
            }
        });
    },

    // Approve submission
    approveSubmission: function(kodeSubmission, kodeVideo, walletChallenger, callback) {
        Swal.fire({
            title: t('approveTitle'),
            text: t('approveWarning'),
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#34C759',
            cancelButtonColor: '#6c757d',
            confirmButtonText: t('approveBtn'),
            cancelButtonText: getLang() === 'id' ? 'Batal' : 'Cancel'
        }).then(function(result) {
            if (result.isConfirmed) {
                var data = {
                    kode_submission: kodeSubmission,
                    kode_video: kodeVideo,
                    wallet_challenger: walletChallenger
                };

                ChelenzAjax.ajax({
                    url: 'api/c6-submission-approve.php',
                    type: 'POST',
                    data: data,
                    dataType: 'text',
                    success: function(response) {
                        var r = $.trim(response);

                        if (r === "success") {
                            Swal.fire({
                                icon: 'success',
                                title: t('submissionApproved'),
                                confirmButtonColor: '#667EEA'
                            }).then(function() {
                                if (callback) callback(true);
                            });
                        } else if (r === "getBukanChallenger") {
                            Swal.fire({
                                icon: 'error',
                                title: t('accessDenied'),
                                text: t('onlyChallenger'),
                                confirmButtonColor: '#667EEA'
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: t('approveFailed'),
                                confirmButtonColor: '#667EEA'
                            });
                        }
                    }
                });
            }
        });
    },

    // Reject submission
    rejectSubmission: function(kodeSubmission, kodeVideo, walletChallenger, callback) {
        Swal.fire({
            title: t('rejectTitle'),
            text: getLang() === 'id' ? 'Masukkan alasan penolakan:' : 'Enter rejection reason:',
            input: 'textarea',
            inputPlaceholder: t('rejectPlaceholder'),
            showCancelButton: true,
            confirmButtonText: t('rejectBtn'),
            cancelButtonText: getLang() === 'id' ? 'Batal' : 'Cancel',
            confirmButtonColor: '#FF3B30',
            cancelButtonColor: '#6c757d',
            inputValidator: function(value) {
                if (!value || value.length < 10) {
                    return t('reasonTooShort');
                }
            }
        }).then(function(result) {
            if (result.isConfirmed) {
                var data = {
                    kode_submission: kodeSubmission,
                    kode_video: kodeVideo,
                    alasan_tolak: result.value,
                    wallet_challenger: walletChallenger
                };

                ChelenzAjax.ajax({
                    url: 'api/c7-submission-reject.php',
                    type: 'POST',
                    data: data,
                    dataType: 'text',
                    success: function(response) {
                        var r = $.trim(response);

                        if (r === "success") {
                            Swal.fire({
                                icon: 'warning',
                                title: t('submissionRejected'),
                                confirmButtonColor: '#667EEA'
                            }).then(function() {
                                if (callback) callback(true);
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: t('rejectFailed'),
                                confirmButtonColor: '#667EEA'
                            });
                        }
                    }
                });
            }
        });
    }
};

// ============================================================
// SHORTCUT FUNCTIONS
// ============================================================

function publishVideo(kodeVideo, walletUser, callback) {
    ChelenzAjax.ubahStatusVideo(kodeVideo, 'published', walletUser, callback);
}

function arsipkanVideo(kodeVideo, walletUser, callback) {
    ChelenzAjax.ubahStatusVideo(kodeVideo, 'archived', walletUser, callback);
}

function hapusVideo(kodeVideo, walletUser, callback) {
    ChelenzAjax.hapusVideo(kodeVideo, walletUser, callback);
}

function tolakVideo(kodeVideo, walletChallenger, callback) {
    ChelenzAjax.tolakVideo(kodeVideo, walletChallenger, callback);
}

function approveSubmission(kodeSubmission, kodeVideo, walletChallenger, callback) {
    ChelenzAjax.approveSubmission(kodeSubmission, kodeVideo, walletChallenger, callback);
}

function rejectSubmission(kodeSubmission, kodeVideo, walletChallenger, callback) {
    ChelenzAjax.rejectSubmission(kodeSubmission, kodeVideo, walletChallenger, callback);
}

function reloadHalaman(delay) {
    var wait = delay || 1500;
    setTimeout(function() {
        location.reload();
    }, wait);
}