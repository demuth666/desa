export interface ManagedVillage {
    id: number;
    kode: string;
    nama: string;
    kecamatan: string | null;
    is_active: boolean;
    users_count: number;
    service_requests_count: number;
    has_related_data: boolean;
}
