### Docker
#### Backup
    docker exec CONTAINER pg_dump -U app app > backup.sql

#### Restore
    cat backup.sql | docker exec -i CONTAINER psql -U app app
