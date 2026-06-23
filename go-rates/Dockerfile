FROM golang:1.26-alpine AS builder

WORKDIR /app

COPY go.mod go.sum ./
RUN go mod download

COPY . .


RUN CGO_ENABLED=0 GOOS=linux go build -o app ./cmd/server/main.go

FROM alpine:3.19

WORKDIR /app


COPY --from=builder /app/app /app/go-rates-app

EXPOSE 8080


CMD ["/app/go-rates-app"]